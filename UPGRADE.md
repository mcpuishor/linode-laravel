# Upgrade Guide

## 1.0.x → 1.1.0

Additive, with one behaviour change to know about.

**Connection failures are now a package exception.** A request that got no
response at all — DNS failure, refused connection, TLS error, timeout — used
to escape as Laravel's `Illuminate\Http\Client\ConnectionException`. It is
now wrapped in `LinodeConnectionException`, which extends `LinodeException`
like everything else the package throws. If you catch `ConnectionException`
around a package call, catch `LinodeConnectionException` instead; the
original is available as `getPrevious()`.

**New:** `nodeBalancers()` and `firewalls()` on the client, the
`linode.retry` config block (off by default, so nothing changes unless you
turn it on). See the README.

## 1.0.0 → 1.0.1

No code changes required. One fix worth knowing about if you are on 1.0.0.

**Action endpoints sent no request body, so they always failed.** Linode's
action endpoints reject a bodyless request with
`400 {"reason":"Invalid JSON"}` — they require an empty JSON object. The
transport sent nothing at all, so every payload-less call failed against the
real API: `suspend()`, `resume()`, `patch()`, `shutdown()`, `mutate()`,
`migrate()`, `rescue()`, `boot()` and `reboot()` without arguments, and
`backups()->enable()` / `->cancel()`.

These now send `{}` and work. If you built a retry or a workaround around any
of them failing, it can go. This matters operationally for `suspend()` in
particular: a suspended cluster is not billable, so it is how non-production
instances get parked.

## 0.x → 1.0

Version 1.0 is the first release with a stability guarantee, so it is also the
release where the rough edges got straightened out. This page lists every
breaking change and what to do about it.

Most applications need to change two things: how they consume `all()`, and how
they call per-cluster database operations. The rest is unlikely to affect you.

---

### 1. PHP 8.4 and Laravel 13 are now required

| | 0.x | 1.0 |
|---|---|---|
| PHP | 8.3+ | **8.4+** |
| Laravel | 12.x | **13.x+** |

Upgrade your application first. There is no 1.0 release supporting Laravel 12;
stay on 0.x until you have migrated.

---

### 2. `all()` returns a `LazyCollection` and fetches every page

Previously `all()` returned an `Illuminate\Support\Collection` containing **only
the first page** of results. Any account with more than one page of records was
silently losing data.

`all()` now returns an `Illuminate\Support\LazyCollection` that walks every page
transparently as you iterate it.

```php
// Before — silently capped at one page
$instances = $linode->instances()->all();   // Collection

// After — every record, one page held in memory at a time
$instances = $linode->instances()->all();   // LazyCollection
```

**What to change.** If you only iterate, nothing:

```php
foreach ($linode->instances()->all() as $instance) { /* unchanged */ }
```

If you relied on `Collection`-only methods, materialise it first:

```php
$linode->instances()->all()->collect();   // -> Collection
```

Two behaviours to be aware of:

- A `LazyCollection` re-runs its source each time you iterate it. Iterating twice
  issues the requests twice — call `->collect()` once and reuse it if that matters.
- Because it is lazy, `->first()` only fetches page one. That is a feature, but it
  means request counts differ from 0.x.

If you want one page and its metadata, that is now explicit:

```php
$page = $linode->instances()->page(2, pageSize: 50);

$page->data;            // Collection<ValueObject>
$page->page;            // 2
$page->pages;           // 7
$page->results;         // 340
$page->hasMorePages();  // true
```

The default page size comes from the new `linode.page_size` config key
(default `100`, Linode's maximum is `500`). Re-publish the config, or set
`LINODE_PAGE_SIZE` in `.env`.

---

### 3. Database engine selection no longer mutates in place

`mysql()` and `postgresql()` used to reconfigure the object they were called on
and return `$this`, so a second call quietly rewired the first.

```php
// Before — $db is now postgresql, and so is $mysql: they are the same object
$db = $linode->databases();
$mysql = $db->mysql();
$db->postgresql();
$mysql->get(123);        // hit the postgresql endpoint

// After — each call returns a new instance, the original is untouched
$mysql = $linode->databases()->mysql();
$postgres = $linode->databases()->postgresql();
```

**What to change.** Nothing, if you chain in one expression as the README always
showed (`$linode->databases()->mysql()->get(123)`). If you stored the result of
`databases()` and selected an engine on it as a separate statement, capture the
return value instead:

```php
// Before
$db = $linode->databases();
$db->mysql();
$db->get(123);

// After
$db = $linode->databases()->mysql();
$db->get(123);
```

---

### 4. Per-cluster database operations moved onto a handle

Operations that act on one cluster now hang off `find()`, which binds an id
without calling the API. This removes the id-threading and matches the
Compute Instance API.

| 0.x | 1.0 |
|---|---|
| `$db->mysql()->suspend(123)` | `$db->mysql()->find(123)->suspend()` |
| `$db->mysql()->resume(123)` | `$db->mysql()->find(123)->resume()` |
| `$db->mysql()->getCredentials(123)` | `$db->mysql()->find(123)->credentials()` |
| `$db->mysql()->resetCredentials(123)` | `$db->mysql()->find(123)->resetCredentials()` |
| `$db->mysql()->ssl(123)` | `$db->mysql()->find(123)->ssl()` |

Note the rename: **`getCredentials()` is now `credentials()`**.

`all()`, `page()`, `get()`, `create()`, `update()` and `delete()` stay on the
collection, so listing and creating are unchanged.

---

### 5. Two database bugs fixed — behaviour changes

**`ssl()` respected only MySQL.** It hardcoded
`databases/mysql/instances/{id}/ssl` regardless of the selected engine, so
PostgreSQL clusters silently received the wrong certificate. It now uses the
selected engine. If you worked around this, remove the workaround.

**`resetCredentials()` used the wrong HTTP verb.** The Linode API defines
`credentials/reset` as `POST`; the package sent `PUT`, so the reset never
actually happened. It now sends `POST`. **Credentials that you believed were
being rotated were not** — audit anything that depended on it.

---

### 6. Exceptions are now typed

Operations used to throw bare `\Exception`, which callers could not
meaningfully catch. There is now a hierarchy, all under
`Mcpuishor\LinodeLaravel\Exceptions`:

```
LinodeException (abstract)
├── LinodeApiException           the API returned an error response
├── EngineNotSelectedException   a database engine was required but not chosen
├── ResourceNotFoundException    a resource was expected but came back empty
├── UnexpectedResponseException  a success response the package cannot use
└── UnknownAttributeException    an attribute was read that does not exist
```

`LinodeApiException` previously extended `\Exception` directly and now extends
`LinodeException`. Existing `catch (\Exception)` and
`catch (LinodeApiException)` blocks keep working.

**What to change.** If you matched on the message text, match on the type:

```php
// Before
catch (\Exception $e) {
    if (str_contains($e->getMessage(), 'engine not selected')) { /* ... */ }
}

// After
catch (EngineNotSelectedException $e) { /* ... */ }
```

The engine message itself changed from `Database engine not selected` to
`No database engine selected. Call mysql() or postgresql() before performing
this operation.`

---

### 7. `ValueObject` is strict by default

Reading an attribute the response does not contain used to return `null`, so a
typo failed silently. It now throws `UnknownAttributeException`, with a
suggestion when the name is close to a real one.

```php
$instance->lable;
// UnknownAttributeException: Unknown attribute [lable] ... Did you mean [label]?
```

**What to change.** For attributes that are genuinely optional, say so:

```php
$instance->has('image')          // true/false, true even when the value is null
$instance->get('image', 'none')  // read with a default
$instance->image ?? 'none'       // isset()/?? work and never throw
$instance->lenient()->image      // null for anything missing, 0.x behaviour
```

`ValueObject` deliberately remains an untyped view rather than a generated DTO:
Linode adds response fields continuously, and passing them straight through
means you can read a new field the day it ships instead of waiting on a release
of this package.

The constructor's second argument changed meaning:

```php
new ValueObject($data, $silentOnNonExistingAttributes = false)  // 0.x, never implemented
new ValueObject($data, strict: true)                            // 1.0
```

The 0.x flag was accepted and then ignored, so passing it had no effect. If you
constructed `ValueObject` directly with a second argument, note that the sense is
now inverted — use the named `strict:` argument.

---

### 8. `json_encode()` on a `ValueObject` now works

`ValueObject` declared a `jsonSerialize()` method without implementing
`JsonSerializable`, so PHP ignored it:

```php
json_encode($instance);   // 0.x: "{}"      <- silently empty
json_encode($instance);   // 1.0: {"id":123,"label":"web-1",...}
```

It now implements `JsonSerializable`, `Arrayable` and `Countable`. If anything
downstream depended on receiving `{}` — an API response, a cached payload, a
stored column — it will now receive the real data. `toJson()` and `toArray()`
were always correct and are unchanged.

---

### 9. New: Compute Instance operations

Nothing breaks here, but the instance surface grew considerably. Power,
lifecycle, backups, disks, config profiles, IPs, stats and transfer are all
reachable from a handle:

```php
$server = $linode->instances()->find(123);

$server->reboot();
$server->resize('g6-standard-4');
$server->backups()->snapshot('pre-deploy');
$server->disks()->find(456)->resize(81920);
```

See the README for the full list.
