# Repository and Release Guide

The repository is already connected to
[github.com/mcpuishor/linode-laravel](https://github.com/mcpuishor/linode-laravel).
This document covers releasing, not initial setup.

## Remote

```bash
git remote -v
# origin  https://github.com/mcpuishor/linode-laravel.git
```

To switch to SSH:

```bash
git remote set-url origin git@github.com:mcpuishor/linode-laravel.git
```

## Continuous integration

`.github/workflows/tests.yml` runs the suite on every push and pull request to
`main` and `develop`, across:

| | |
|---|---|
| PHP | 8.4, 8.5 |
| Laravel | 13.* |
| Dependencies | `prefer-lowest` and `prefer-stable` |

`fail-fast` is off so one failing leg does not mask the others. The
`prefer-lowest` leg matters: it proves the lower bounds declared in
`composer.json` are actually installable, not just asserted.

No secrets are required — the suite never reaches the network.

## Cutting a release

Releases are tagged, and Packagist picks them up from the tag.

1. **Make sure the suite is green** and the constraints still resolve at both ends:

   ```bash
   composer update --prefer-lowest --prefer-dist && composer test
   composer update --prefer-stable --prefer-dist && composer test
   composer validate --strict
   ```

2. **Document anything breaking.** This package is public, so a breaking change
   needs a before/after migration path in [UPGRADE.md](UPGRADE.md), not just a
   changelog line. Bug fixes that silently change behaviour count as breaking —
   call those out especially clearly.

3. **Tag using `vX.Y.Z`**, matching the existing tags:

   ```bash
   git tag -a v1.0.0 -m "v1.0.0"
   git push origin v1.0.0
   ```

4. **Publish the GitHub release** (optional but recommended):

   ```bash
   gh release create v1.0.0 --title "v1.0.0" --notes-file UPGRADE.md
   ```

### Versioning

Standard semver, which Composer relies on for resolution:

- **Major** — any breaking change, including a behaviour-changing bug fix, a
  dropped PHP or Laravel version, or a renamed method.
- **Minor** — new endpoints or new optional arguments.
- **Patch** — fixes that do not change a documented signature or behaviour.

Bumping the minimum PHP or Laravel version is a **major** bump.

## Packagist

The package is published as `mcpuishor/linode-laravel`.

If the GitHub service hook is configured, Packagist updates itself on push and
nothing further is needed. Otherwise, trigger an update from the package page
after tagging.

To verify what a release will actually contain:

```bash
composer archive --format=tar --dir=/tmp && tar -tf /tmp/linode-laravel-*.tar
```

## Branches

`main` is the release branch and what tags are cut from. `develop` is also
covered by CI if you use it.
