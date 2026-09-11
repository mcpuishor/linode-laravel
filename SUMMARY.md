# Package Summary

An orientation document for contributors. For usage see [README.md](README.md);
for migrating from 0.x see [UPGRADE.md](UPGRADE.md).

## What this package covers

A Laravel wrapper around the [Linode API v4](https://techdocs.akamai.com/linode-api/reference/api).

| Area | Status |
|------|--------|
| Compute Instances | Power, lifecycle, backups, disks, config profiles, IPs, firewalls, NodeBalancers, volumes, stats, transfer, types, kernels |
| Managed Databases | MySQL and PostgreSQL: CRUD, suspend/resume, patch, credentials, SSL, advanced config, PostgreSQL connection pools |
| NodeBalancers | CRUD, types, stats, firewalls; configs (CRUD, rebuild); backend nodes (CRUD, modes, observed status, find-by-address, idempotent create) |
| Cloud Firewalls | CRUD, enable/disable, rules; devices (create, delete, find-by-entity, idempotent create/delete) |
| Regions | List, get, availability |
| Everything else | Reachable through `Transport` directly |

Linode's beta *Linode Interfaces* surface (`/interfaces`, `/interfaces/settings`,
`upgrade-interfaces`, config-profile interfaces) is deliberately not wrapped yet.

## Architecture

Three layers, deliberately thin:

```
LinodeClient          entry point; resolves resources
   |
   +-- Resource       a collection endpoint: all(), page()
   |     Instances, Database, Regions, Disks, ConfigProfiles, ConnectionPools
   |
   +-- Item           a handle bound to one record: get(), plus its operations
         Instance, ManagedDatabase, Disk, ConfigProfile, Backups
                |
           Transport  HTTP, auth, URL building, error translation
```

**`LinodeClient`** resolves resources. Its resource methods are `protected` on
purpose — that is what routes `LinodeClient::instances()` through
`__callStatic`. Making them public turns every static call into a "non-static
method cannot be called statically" Error. `__call` guards against dispatching
to itself for unknown names.

**`Resource`** is a collection endpoint. `all()` returns a `LazyCollection` that
walks every page; `page()` returns one `Page` with its metadata.

**`Item`** is a handle bound to an already-identified record. Constructing one
performs no HTTP call — `find()` only remembers which record to act on. This is
what lets sub-resources read naturally:
`$linode->instances()->find(123)->disks()->find(456)->resize(81920)`.

**`PaginatesEndpoints`** is a trait so both `Resource` and `Item` can paginate.
Two details matter: records are yielded without keys, because `yield from` would
restart keys at 0 on every page and silently overwrite earlier records; and an
empty page breaks the loop, guarding against an endpoint that claims more pages
than it can serve.

**`ValueObject`** is an immutable view over a decoded response, not a generated
DTO. That is a deliberate trade: Linode adds response fields continuously, and
passing them through unmodified means callers read a new field the day it ships
rather than waiting on a release here. Strict mode (on by default) covers the
usual downside by throwing on unknown attributes instead of returning `null`.

**`Database`** is immutable. `mysql()` and `postgresql()` return a clone scoped
to that engine rather than mutating `$this`. Without an engine it reads the
account-wide `databases/instances` endpoint, which is real and engine-agnostic;
operations that only exist per-engine throw `EngineNotSelectedException`.

## Layout

```
config/linode.php              api key, url, version, timeout, page_size
src/
  LinodeClient.php             entry point
  LinodeLaravelServiceProvider.php
  Transport.php                HTTP layer
  Resource.php                 base: collection endpoints
  Item.php                     base: id-bound handles
  Page.php                     one page + pagination metadata
  ValueObject.php              immutable response view
  DatabaseEngine.php           mysql | postgresql
  Concerns/
    PaginatesEndpoints.php     shared paging logic
  Instances.php  Instance.php
  Backups.php
  Disks.php      Disk.php
  ConfigProfiles.php  ConfigProfile.php
  Database.php   ManagedDatabase.php
  ConnectionPools.php
  Regions.php
  Casts/AsValueObject.php      Eloquent cast for storing responses
  Exceptions/                  LinodeException + five subclasses
tests/
  Unit/                        per-resource behaviour
  Feature/                     config and exception integration
  Fixtures/                    canned API payloads
```

## Testing

```bash
composer test
```

The suite is fully offline. `tests/TestCase.php` calls
`Http::preventStrayRequests()`, so a request that is not explicitly faked fails
the test instead of reaching the network — this previously went unnoticed and
the suite was making live calls to `api.linode.com`.

Two conventions when adding tests:

- Stub list endpoints with a trailing `?*` (e.g. `.../instances?*`). Paginated
  requests always carry `page` and `page_size`, so a stub without it will not match.
- Single-resource GETs are **not** wrapped in a `data` envelope. Only list
  endpoints use `{"data": [...], "page": n, "pages": n, "results": n}`.

## Adding an endpoint

1. Confirm the path, method and request body against the
   [API reference](https://techdocs.akamai.com/linode-api/reference/api-summary)
   rather than inferring them.
2. Put it on the `Item` handle if it acts on one record, on the `Resource` if it
   acts on the collection.
3. Use `paginate()` for list responses, `action()` for POSTs that return an
   empty body, `read()` for sub-path reads.
4. Cover it with a faked request asserting the URL, method and body.
5. If it changes an existing signature, add it to [UPGRADE.md](UPGRADE.md).
