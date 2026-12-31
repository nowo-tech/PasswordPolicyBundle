# Upgrade Guide

## Table of contents

- [Unreleased](#unreleased)
- [To 1.14.2](#to-1142)
- [To 1.14.1](#to-1141)
- [To 1.14.0](#to-1140)
- [To 1.13.0](#to-1130)
  - [To 1.13.0](#to-1130-1)
- [To 1.12.0](#to-1120)
  - [To 1.12.0](#to-1120-1)
- [To 1.11.2](#to-1112)
- [To 1.11.1](#to-1111)
- [To 1.11.0](#to-1110)
- [To 1.10.0](#to-1100)
- [To 1.9.0](#to-190)
- [To 1.8.0](#to-180)
- [To 1.7.0](#to-170)
- [To 1.6.1](#to-161)
- [To 1.6.0](#to-160)
- [To 1.5.0](#to-150)
- [To 1.4.8](#to-148)
- [To 1.4.7](#to-147)
- [To 1.4.6](#to-146)
- [To 1.4.5](#to-145)
- [General Upgrade Process](#general-upgrade-process)
- [From 1.4.3 to 1.4.4](#from-143-to-144)
- [Upgrade Instructions by Version](#upgrade-instructions-by-version)
  - [Upgrading to 1.4.4](#upgrading-to-144)
  - [Upgrading to 1.4.2](#upgrading-to-142)
  - [Upgrading to 1.4.1](#upgrading-to-141)
  - [Upgrading to 1.4.0](#upgrading-to-140)
  - [Upgrading to 1.3.0](#upgrading-to-130)
  - [Upgrading to 1.2.3](#upgrading-to-123)
  - [Upgrading to 1.2.2](#upgrading-to-122)
  - [Upgrading to 1.2.1](#upgrading-to-121)
  - [Upgrading to 1.2.0](#upgrading-to-120)
  - [Upgrading to 1.1.1](#upgrading-to-111)
  - [Upgrading to 1.1.0](#upgrading-to-110)
  - [Upgrading to 1.0.0](#upgrading-to-100)
  - [Upgrading to 0.0.14](#upgrading-to-0014)
  - [Upgrading to 0.0.13](#upgrading-to-0013)
  - [Upgrading to 0.0.12](#upgrading-to-0012)
  - [Upgrading to 0.0.11](#upgrading-to-0011)
  - [Upgrading to 0.0.10](#upgrading-to-0010)
  - [Upgrading to 0.0.9](#upgrading-to-009)
  - [Upgrading to 0.0.8](#upgrading-to-008)
  - [Upgrading to 0.0.6](#upgrading-to-006)
  - [Upgrading to 0.0.5](#upgrading-to-005)
  - [Upgrading to 0.0.4](#upgrading-to-004)
  - [Upgrading to 0.0.3](#upgrading-to-003)
  - [Upgrading to 0.0.2](#upgrading-to-002)
  - [Upgrading to 0.0.1](#upgrading-to-001)
- [Troubleshooting Upgrades](#troubleshooting-upgrades)
  - [Common Issues](#common-issues)
  - [Getting Help](#getting-help)
- [Version Compatibility](#version-compatibility)
- [Notes](#notes)

## Unreleased

## To 1.14.2

From **1.14.1**:

```bash
composer update nowo-tech/password-policy-bundle
```

From **1.14.1**. No database schema change. Nothing to do when the options below are unset or literals of 0 or more.

**`entities.<class>.passwords_to_remember` as an environment variable** (`%env(int:NAME)%`): the `PasswordPolicy` validator
counted it as `0`, so it did not compare a new password with the history of the entity; the history itself was kept with the
right limit. Now the validator uses the value of the variable too. **Users can no longer choose one of their last passwords
again**, as with a literal. Check the value in every environment:

| Variable | Until now | From now on |
| --- | --- | --- |
| A number, 1 or more | The validator compared with none | The validator compares with that many |
| `0` | None | None |
| Empty, without `default:` | Error | The default, `3` |
| Not defined or empty, with `%env(int:default::NAME)%` | `0`: none, and the history was removed | The default, `3` |
| Below 0 | None; the oldest history entries were removed | The same, with a deprecation (below) |
| Text that is not a number | The validator compared with none; a Symfony error at every save | An error that names the option |
| Not a whole number (`0.5`, `-0.5`, `1e-3`) | Cut to a whole number: `0.5` was `0` and removed the history | An error that names the option |

**Where the error appears:** at every save through Doctrine (`flush()`) on the entity manager of that entity, also one without
password changes, for example a login that saves something, and where passwords are checked. Correct the value before you
update.

**A number below 0 is deprecated**, as a literal or in an environment variable, and version 2.0 will refuse it; until then it
works as before.

**Warning: `0` is not the same as a negative number. It deletes the stored password history of each user at the next password
change**, while `-1` deletes only the oldest entry (`-2` the two oldest, and so on). Both compare a new password with no earlier
one. Choose one:

- **To keep the history, write a positive number**, for example `5`: that many entries are kept and the check is turned on, so
  users can no longer choose one of those passwords again.
- To compare with no earlier password and delete the history, write `0`.

**`expire_when_never_changed` as an environment variable** now follows the variable. Until now it counted as `true`, or the
build stopped with `Environment variables "bool:NAME" are never used`. Empty text, or text that is not a boolean, counts as
`false`, the default.

## To 1.14.1

From **1.14.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

## To 1.14.0

From **1.13.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

Target 1.14.0 (minor). `composer update nowo-tech/password-policy-bundle` also installs `nowo-tech/transaction-doctrine` ^1.6 (and `nowo-tech/transaction-contract`); nothing of it is registered or wired by this bundle.

- **Behaviour change (on by default):** with the history listener, a password change now locks the subject's row inside your flush and fails with `Nowo\PasswordPolicyBundle\Exceptions\PasswordChangeConflictException` when another request changed the stored password after this one loaded the user. The whole flush rolls back and the ORM closes that EntityManager (as after any failed flush). Answer it like any lock conflict: with `NowoTransactionDoctrineBundle` registered it becomes 409 + `CONFLICT_001` by itself; otherwise catch it on your change-password action and ask the user to retry (reload the user first). See [CONCURRENCY.md](CONCURRENCY.md).
- A password written with DQL or plain DBAL while a managed copy of the user is changed in the same request now fails that copy's flush with the conflict: reload the user after such a write.
- **FrankenPHP worker mode with kernel reset off:** a failed password change (conflict, deadlock, lock-wait timeout) closes your EntityManager, and Symfony's `doctrine` registry replaces closed managers only on `kernel.reset`. The bundle's worker boundary listener now replaces such a manager at the next request / message / outermost command. If your worker bypasses that listener, do one of the following: register `NowoTransactionDoctrineBundle` (its worker hygiene resets closed managers), reset closed managers yourself (`ManagerRegistry::resetManager()`), or set `password_change_lock: false`.
- Two concurrent logins that both rehash the password (`PasswordUpgraderInterface::upgradePassword()` flushes) now conflict: the second login's flush fails. Your `upgradePassword()` may catch `PasswordChangeConflictException` and treat it as "already upgraded"; the closed manager is replaced at the next boundary (or reset it yourself if the request keeps using Doctrine).
- With transaction-doctrine write units: validate the new password inside the replayed unit, or do not auto-replay password changes (a MySQL / MariaDB deadlock replay would otherwise skip the reuse check).
- To keep the old behaviour (no lock, lost updates possible) set `password_change_lock: false` on the entity.
- With `history_listener: false` nothing changes; lock the subject yourself before validating (see [CONCURRENCY.md — Residual risks](CONCURRENCY.md#residual-risks)).

## To 1.13.0

From **1.12.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

### To 1.13.0

From **1.12.x**: `composer update nowo-tech/password-policy-bundle`. Target 1.13.0. Nothing to change: same defaults,
same validation results, same events at the same moments.

- **`PasswordReuseDetectedEvent` for entities.** It is now dispatched for entity validations too, right after
  `PasswordReuseAttemptedEvent`. If you listen to **both** events for the same purpose (e.g. counting reuse attempts),
  keep only one listener, or skip `PasswordReuseDetectedEvent` when you already handled the entity event.
- **Deprecated entity accessors (removed in 2.0).** Replace, in your listeners:

  | Deprecated | Use |
  | --- | --- |
  | `PasswordChangedEvent::getUser()` | `getSubjectClass()` / `getSubjectId()`, or listen to `PasswordChangeRecordedEvent` |
  | `PasswordHistoryCreatedEvent::getUser()`, `::getPasswordHistory()` | `PasswordChangeRecordedEvent` (`getChangedAt()`, `getRemovedEntriesCount()`); entries through `PasswordHistoryRepositoryInterface::findRecent()` |
  | `PasswordReuseAttemptedEvent::getUser()`, `::getPasswordHistory()` | `PasswordReuseDetectedEvent` (`getMatchType()`, `getUsedAt()`) |
  | `PasswordExpiredEvent::getUser()` | `getSubjectClass()` / `getSubjectId()`, or listen to `PasswordExpiryDetectedEvent` |

  Load the user from your own repository by the subject id when you need it.

## To 1.12.0

From **1.11.2**:

```bash
composer update nowo-tech/password-policy-bundle
```

### To 1.12.0

From **1.11.x**:

- **Event timing (REQ-ARCH-001 rule 7).** `PasswordHistoryCreatedEvent` and `PasswordChangedEvent` are now dispatched
  on Doctrine `postFlush`, after the flush committed, instead of inside `onFlush`. Same classes and payloads. Review
  listeners that relied on running inside the flush: changes they make to entities are no longer part of that flush
  (flush them yourself, or better, do the work in a later unit of work); and they are no longer called for a flush
  that fails. Do not flush from a `postFlush` listener that runs before the bundle's one.
- Listeners on these events can no longer veto a password change by throwing: the change is already committed, and
  the exception only reaches the caller of `flush()`. Validate before the flush (constraint or `preFlush`) instead.
- New, opt-in: expiry of a non-entity security user. Alias
  `Nowo\PasswordPolicyBundle\Subject\CurrentPasswordPolicySubjectProviderInterface` to
  `Nowo\PasswordPolicyBundle\Subject\TokenPasswordPolicySubjectProvider` (or your own provider). Without it nothing
  changes: only `HasPasswordPolicyInterface` users are checked.
- New: `Nowo\PasswordPolicyBundle\Service\PasswordExpiryCheckerInterface` and `PasswordExpiryDetectedEvent`. A custom
  `PasswordExpiryServiceInterface` implementation does not have to implement the new interface; the expiry listener
  still only needs `PasswordExpiryServiceInterface`.
- `PasswordExpiryService` and `PasswordExpiryListener` take an optional last constructor argument
  (`$subjectProvider`); if you build them yourself nothing changes.

## To 1.11.2

From **1.11.1**: patch, no configuration change.

```bash
composer update nowo-tech/password-policy-bundle
```

- `PasswordPolicyWorkerBoundaryListener` (`@internal`) tracks the units of work with `Worker\UnitOfWorkFrames`
  (console frames, main-request depth, message flag) at `PHP_INT_MAX` instead of a depth counter: the outermost command
  clears the password listeners even when another console listener throws or stops propagation. It now also listens to
  `kernel.finish_request`, `kernel.terminate` at `PHP_INT_MAX` (heals a request left in flight by a throwing
  `kernel.exception` listener), `console.error` and `WorkerMessageSkipEvent`; its console methods take the console event.

## To 1.11.1

From **1.11.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

## To 1.11.0

From **1.10.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

New minor: nothing to change. With nowo-tech/user-kit-bundle installed, the `password_history` eraser and export
provider register automatically (UserKit erasure now deletes the password history and the export gains a
`password_history` section with change dates only). Set `nowo_password_policy.personal_data.enabled: false` if your
application already erases these rows.

**Export section key clash.** The export section key is `password_history`. UserKit's `PersonalDataExporter` throws a
`LogicException` ("Duplicate personal data export section") when two providers use the same key, so if your
application already registers its own `password_history` export provider (a host application may), the whole GDPR export fails
after the update. In the same upgrade, either remove your own provider (and your own `password_history` eraser, which
then has nothing left to delete) or set `nowo_password_policy.personal_data.enabled: false`.

**Custom history adapters.** A custom `PasswordHistoryRepositoryInterface` adapter should also implement
`ErasablePasswordHistoryRepositoryInterface` (`removeAll()`). Otherwise the eraser port erases nothing from it and logs
an `error`, and the UserKit `password_history` eraser is not registered (the reason is in the container compilation
log), so UserKit does not report the history as erased.

## To 1.10.0

From **1.9.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

No change is required: every new port is wired to a default that keeps the 1.9 behaviour.

- The Doctrine entity listener is also tagged on `postFlush`, where it dispatches the new
  `PasswordChangeRecordedEvent` (scalar subject class and id) after each recorded change. Subscribers that count every
  event the bundle dispatches will see it.
- `PasswordEntityListener` (not final) has a new public method `postFlush()`; a subclass that already defines one must
  call the parent.
- Passwords longer than 72 bytes or containing a NUL byte, hashed by Symfony's `auto` / `bcrypt` hasher, are now matched
  by the reuse checks (they were never matched before): such users may now see a "password used before" violation.
- `PasswordHistoryRecorderInterface::record()` and the read-only subject checker throw `ConfigurationException` for a
  subject class that matches no `nowo_password_policy.entities` key.
- `PasswordPolicyValidator::__construct()` has two new optional arguments, `$subjectResolver` and `$reuseChecker`
  (wired by the extension). Without them, `#[PasswordPolicy]` on a non-entity object still throws `ValidationException`.
- The events `PasswordChangedEvent`, `PasswordExpiredEvent`, `PasswordHistoryCreatedEvent` and
  `PasswordReuseAttemptedEvent` have new methods `getSubjectClass()` and `getSubjectId()`; a subclass that already
  declares methods with those names and other signatures must rename them.
- To adopt the ports (history outside Doctrine, `#[PasswordPolicy]` on commands), see
  [USAGE — Using it from a DDD / hexagonal application](USAGE.md#using-it-from-a-ddd--hexagonal-application).

## To 1.9.0

From **1.8.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

- New users now get `passwordChangedAt` when they are persisted. Rows created before this release may still have it
  null and never expire; back-fill them, e.g. `UPDATE app_user SET password_changed_at = NOW() WHERE password_changed_at IS NULL`
  (adapt table / column), then optionally enable `nowo_password_policy.expire_when_never_changed: true` so any remaining
  null date counts as expired.

## To 1.8.0

From **1.7.0**:

```bash
composer update nowo-tech/password-policy-bundle
```

- Log context `user_identifier` is now a pseudonym (`sha256:` + 16 hex characters of the SHA-256 of the identifier) instead of the raw e-mail / username. Update log searches or alerts that matched the raw value.
- The reuse / extension check only looks at the newest `passwords_to_remember` history entries of the entity class. Rows beyond that limit (for example after lowering it) no longer block a password.
- `PasswordPolicyService::__construct()` has a new optional `$historyLimits` argument (wired by the extension).

## To 1.7.0

From **1.6.1**:

```bash
composer update nowo-tech/password-policy-bundle
```

- `PasswordExpiryListener::__construct()` gains an optional last argument `?ClockInterface $clock = null`. If you register the listener yourself or subclass it, nothing breaks; pass a clock to freeze time in tests.
- The listener no longer carries `#[AsEventListener]` (it was never autoconfigured). If you relied on autoconfiguration of a subclass, tag it with `kernel.event_listener` (event `kernel.request`) yourself.

## To 1.6.1

From **1.6.0** — constraint accepts named arguments (checkCurrentPassword opt-out works).

```bash
composer update nowo-tech/password-policy-bundle
```

- `PasswordPolicy` now accepts named arguments (`#[PasswordPolicy(checkCurrentPassword: false, detectExtensions: true)]`). Prefer them over the options array, which Symfony 7.4 deprecates and Symfony 8 ignores.

## To 1.6.0

From **1.5.0** — current password rejected, non-string values handled, YAML extension settings honoured, Symfony >=6.4.

```bash
composer update nowo-tech/password-policy-bundle
```

- Symfony **6.0–6.3** is no longer supported: the bundle requires `^6.4 || ^7.0 || ^8.0`.
- `PasswordPolicy` now rejects the user's **current** password too. This assumes the usual flow (validate, then hash and set the new password). If you hash and set the new password on the entity before validating it, set `checkCurrentPassword` to `false` on the constraint.
- `detect_password_extensions` / `extension_min_length` in YAML now take effect when the constraint does not set `detectExtensions` / `extensionMinLength`. If you enabled them in YAML, extension detection starts running.

## To 1.5.0

From **1.4.8** — DI wiring fixed - events, logging, cache and flash throttle storage now work in real apps; runtime dependencies declared.

```bash
composer update nowo-tech/password-policy-bundle
```

- Events are now actually dispatched, logging works and `enable_cache` takes effect: existing listeners/subscribers will start receiving events.
- `flash_throttle_storage: cache` and `flash_throttle_storage_service` now work (the kernel used to fail to boot); a wrong service id fails at compile time with `ServiceNotFoundException`.
- `doctrine/orm`, `doctrine/collections`, `symfony/password-hasher` and `symfony/security-core` are now hard dependencies. Native password hashes no longer go through the Symfony hasher fallback.

## To 1.4.8

From **1.4.7** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/password-policy-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.4.7

From **1.4.6** — dependency and CI refresh only. No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/password-policy-bundle
```

## To 1.4.6

From **1.4.5** — CI workflow YAML only. **No application upgrade steps.**

```bash
composer update nowo-tech/password-policy-bundle
```

## To 1.4.5

From **1.4.4** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/password-policy-bundle
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

This guide provides step-by-step instructions for upgrading the Password Policy Bundle between versions.

## General Upgrade Process

1. **Backup your configuration**: Always backup your `config/packages/nowo_password_policy.yaml` file before upgrading
2. **Check the changelog**: Review [CHANGELOG.md](CHANGELOG.md) for breaking changes in the target version
3. **Update composer**: Run `composer update nowo-tech/password-policy-bundle`
4. **Update configuration**: Apply any configuration changes required for the new version
5. **Clear cache**: Run `php bin/console cache:clear`
6. **Test your application**: Verify that password policy functionality works as expected

## From 1.4.3 to 1.4.4

Patch release for FrankenPHP worker mode when the kernel is **not** reset between requests (`reset_kernel: false` / no `services_resetter`). No config migration. Details: [Upgrading to 1.4.4](#upgrading-to-144) and [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).

## Upgrade Instructions by Version

### Upgrading to 1.4.4

**Release Date**: 2026-09-24

#### What's New

- FrankenPHP worker hardening (no kernel reset between requests). See [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).

#### Behaviour Changes

- **`PasswordExpiryListener`** now only acts on main requests that matched a SecurityBundle firewall (request attribute `_firewall_context`). Routes outside every firewall have no authenticated user, so nothing changes for correctly configured apps. If you set `expiry_listener.priority` above the firewall listener (`8`), the check is skipped: keep the priority at `8` or lower (default `0`).
- **Validator:** the `{{ days }}` parameter is localized per call with the translator locale; the bundle no longer calls `Carbon::setLocale()`. If your app relied on that side effect to set Carbon's global locale, set it yourself.
- **`PasswordEntityListener`** implements `ResetInterface` and clears its duplicate guard at the start of every `onFlush`.

#### Breaking Changes

None (no config keys or constructor signatures changed).

#### Migration Steps

1. **Update the bundle** (if you use Composer):
   ```bash
   composer update nowo-tech/password-policy-bundle
   ```
2. Clear the Symfony cache and smoke-test password change + expiry flash flows under worker mode if you use FrankenPHP.

### Upgrading to 1.4.2

**Release Date**: 2026-08-19

#### What's New

- **CI:** `composer audit --locked` after dependency install (REQ-SEC / P3). No application upgrade steps.

#### Breaking Changes

None.

#### Migration Steps

1. **Update the bundle** (if you use Composer):
   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

### Upgrading to 1.4.1

**Release Date**: 2026-08-18

#### What's New

- No application upgrade steps. **Demos only:** Hot Reload Bundle `^1.4` (FrankenPHP Mercure/`hot_reload`, `dev`/`test`).

#### Breaking Changes

None for application consumers of `nowo-tech/password-policy-bundle`.

#### Migration Steps

1. **Update the bundle** (if you use Composer):
   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

### Upgrading to 1.4.0

**Release Date**: 2026-07-29

#### What's New

- Optional `Psr\Clock\ClockInterface` for testable time in expiry / history / validator (defaults to system clock when omitted).
- FrankenPHP Friendly docs/banner; Symfony 8 demo supports `FRANKENPHP_MODE=classic|worker` (default worker) on FrankenPHP PHP 8.5.
- Maintainer tooling: `make demo-smoke`, `make down-dev`, stricter `release-check-demos`, PHPUnit direct-deprecation fail, PHPStan FrankenPHP rules.

#### Breaking Changes

- Several core classes are now `final` (`NowoPasswordPolicyBundle`, Configuration/Extension where applicable, some services). If you were subclassing them, stop extending and use composition / decoration instead.
- Runtime behaviour for normal consumers is unchanged.

#### Configuration Changes

None required. Clock is optional and auto-wired when a `Psr\Clock\ClockInterface` service exists.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. If you subclassed a now-`final` class, refactor to decoration or custom services.

4. (Maintainers) For the repo demo: set `FRANKENPHP_MODE` in `demo/symfony8/.env` and run `make demo-smoke` if needed.

---

### Upgrading to 1.3.0

**Release Date**: 2026-07-22

#### What's New (REQ-I18N-003)

- **Translation domain** is now `NowoPasswordPolicyBundle` (files: `src/Resources/translations/NowoPasswordPolicyBundle.{locale}.yaml`).
- **Bundle class** renamed to `Nowo\PasswordPolicyBundle\NowoPasswordPolicyBundle`.
- PHP namespaces under `Nowo\PasswordPolicyBundle\` are unchanged.
- DI config alias `nowo_password_policy` is unchanged.
- YAML message key root `nowo_password_policy` is unchanged.

#### Breaking Changes

- App translation overrides and `->trans(..., [], 'PasswordPolicyBundle')` must switch to domain `NowoPasswordPolicyBundle`.

#### Configuration Changes

Update `config/bundles.php` (recommended):

```php
return [
    // ...
    Nowo\PasswordPolicyBundle\NowoPasswordPolicyBundle::class => ['all' => true],
];
```

`PasswordPolicyBundle::class` still works via a deprecated `class_alias`, but prefer the new class name.

If you override messages in the application:

```text
translations/PasswordPolicyBundle.en.yaml  →  translations/NowoPasswordPolicyBundle.en.yaml
```

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Update `config/bundles.php` to `NowoPasswordPolicyBundle::class`.

3. Rename any app-level translation files/domain from `PasswordPolicyBundle` to `NowoPasswordPolicyBundle`.

4. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

5. Verify expiry flash messages and validator violations still translate correctly.

---

### Upgrading to 1.2.3

**Release Date**: 2026-07-16

#### What's New

- **Demo layout**: Only the Symfony 8 demo remains under `demo/symfony8`. Symfony 6 and 7 demo trees were removed to reduce maintenance.

#### Breaking Changes

None for applications using the bundle from Composer. This change affects only the repository demo projects.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle (optional for consumers — no runtime API change):

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. If you previously ran local demos from this repository:

   ```bash
   cd demo
   make up-symfony8
   ```

   Do not use `make up-symfony6` / `make up-symfony7` (targets removed).

---

### Upgrading to 1.2.2

**Release Date**: 2026-07-16

#### What's New

- **CI / maintainer tooling**: GitHub Actions enforces REQ-GIT-001 (`git-hygiene` job). Optional local cleanup via `make strip-cursor-coauthor-from-history`. See [GITHUB_CI.md](GITHUB_CI.md).
- **Tests**: Broader coverage for configuration validation and expiry flash throttle paths (no public API change).
- **Hardening**: Password expiry flash is skipped when no session is available (no exception).

#### Breaking Changes

None. Backward-compatible patch release.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache if you refresh container definitions after pull:

   ```bash
   php bin/console cache:clear
   ```

No application configuration changes are required.

---

### Upgrading to 1.2.1

**Release Date**: 2026-07-15

#### What's New

- **Code of Conduct**: Contributor Covenant 2.1 at the repository root for community standards and reporting guidelines.

#### Breaking Changes

None. Documentation-only patch release.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle (optional — no runtime changes):

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

No cache clear or configuration changes are required.

---

### Upgrading to 1.2.0

**Release Date**: 2026-07-15

#### What's New

- **Expiry flash strategies**: `expiry_listener.flash_strategy` controls how often the password expiry flash is shown (`always`, `once_per_session`, `interval`, `never`). Use `flash_throttle_storage: cache` with Redis/Memcached for FrankenPHP workers or Kubernetes multi-pod.

#### Breaking Changes

None. Default remains `flash_strategy: always` (same behaviour as before).

#### Configuration Changes

Optional — to stop the flash on every page navigation after login:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
```

Or remind on a timer (shared cache recommended in production clusters):

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: interval
        flash_interval_minutes: 15
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
```

See [Flash notification strategies](CONFIGURATION.md#flash-notification-strategies) and [FrankenPHP, Kubernetes, and shared storage](CONFIGURATION.md#frankenphp-kubernetes-and-shared-storage).

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Set `flash_strategy` if the default `always` is too noisy for your UX.

---

### Upgrading to 1.1.1

**Release Date**: 2026-07-14

#### What's New

- **Faster extension detection**: When `detect_password_extensions` is enabled, password-change validation uses deduplicated base-password candidates instead of redundant hash checks (behaviour unchanged).
- **Documentation**: Route configuration recommendations for expiry (`notified_routes` / `excluded_notified_routes`) and notes on validation cost in [CONFIGURATION.md](CONFIGURATION.md).

#### Breaking Changes

None. Backward-compatible patch release.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Optionally review [Route configuration recommendations](CONFIGURATION.md#route-configuration-recommendations) for expiry performance.

---

### Upgrading to 1.1.0

**Release Date**: 2026-07-09

#### What's New

- **GitHub Spec Kit** for maintainers: baseline spec and code inventory under `specs/001-baseline/`, plus [SPEC-KIT.md](SPEC-KIT.md) for installation and Cursor Agent workflow.
- **Documentation**: Updated [SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md) with clearer scope (password history, expiry, reuse — not complexity rules).
- **Demos**: Symfony 6 and 7 Docker images include PHP `intl`.

#### Breaking Changes

None. Runtime bundle API and configuration are unchanged from **1.0.0**.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 1.0.0

**Release Date**: 2026-06-23

#### What's New

- **First stable release (1.0.0)**: The bundle API and configuration are considered stable. Upgrading from **0.0.14** (or any 0.0.x release) requires no code or configuration changes.
- **Demo tooling fix**: `make update-deps` in demo projects now runs `docker-compose` correctly (see [CHANGELOG.md](CHANGELOG.md)).

#### Breaking Changes

None. This release is backward-compatible with the entire 0.0.x series.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer require nowo-tech/password-policy-bundle:^1.0
   ```

   Or, if you already use a 0.0.x constraint:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.14

**Release Date**: 2026-06-23

#### What's New

- **PHP 8.4 compatibility**: Fixed deprecation when checking locked routes without an authenticated user (`PasswordExpiryService::getEntityConfiguration()`).
- **CI and demos**: Extended Symfony coverage (7.4, 8.1); demo projects updated accordingly.
- **Tooling and docs**: CodeRabbit workflow, spec-driven development guide, Makefile `update-deps` targets, corrected GitHub repository URLs.

#### Breaking Changes

None. This is a backward-compatible bug fix and maintenance release.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.13

**Release Date**: 2026-04-17

#### What's New

- **No duplicate expiry flash in multi-request flows**: `PasswordExpiryListener` now avoids adding an expiry flash when an equivalent message is already present in the session flash bag (`peek` + strict comparison).
- **FrankenPHP-safe dedup**: Keeps request-scoped dedup guard and adds flash-bag dedup, with no static/global process state.

#### Breaking Changes

None. This is a backward-compatible bug fix.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.12

**Release Date**: 2026-04-17

#### What's New

- **Single flash per request**: Password expiry notification flash messages are now emitted only once per request lifecycle by `PasswordExpiryListener`.
- **FrankenPHP-safe behavior**: The guard is request-scoped (request attribute) and does not use static/shared process state, which keeps behavior predictable under persistent workers.

#### Breaking Changes

None. This is a backward-compatible bug fix.

#### Configuration Changes

None required.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.11

**Release Date**: 2026-04-15

#### What's New

- **Route name patterns**: You can use globs (`*`, `?`) or delimited PCRE (`~…~`, `#…#`, `/…/`) in `notified_routes` and `excluded_notified_routes` instead of listing every route name. Optional `reset_password_route_pattern` picks the reset route name from the application router (first match in alphabetical order; see [CONFIGURATION.md](CONFIGURATION.md#route-name-patterns)).
- **Configuration validation**: Invalid PCRE patterns in those fields fail at compile time. Duplicate `notified_routes` checks across multiple entities ignore **pattern-like** entries (wildcards or delimited regex), because overlap is only meaningful at runtime.

#### Breaking Changes

None for normal applications using the bundle’s services. If you maintain a **custom implementation** of `PasswordExpiryServiceInterface` (e.g. in tests), add `isRouteExcluded(string $routeName, ?string $entityClass = null): bool` to match the interface.

#### Configuration Changes

Optional. You can keep existing YAML-only lists of literal route names; behaviour is unchanged. To adopt patterns, see [CONFIGURATION.md](CONFIGURATION.md#route-name-patterns).

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.10

**Release Date**: 2026-04-15

#### What's New

- **Tooling & docs**: GitHub templates (`CODEOWNERS`, PR template, security policy), `sync-releases` workflow, `validate-translations` Makefile target, translation override notes in [USAGE.md](USAGE.md), and README/test wording aligned with project standards.
- **Demos**: Stricter `.env.example` / `.gitignore` layout; per-demo `PORT` and `DEFAULT_URI`; MySQL only on the Docker network (no host port mapping). Demo `release-check` runs `update-bundle-all` before tests.
- **Developer experience**: `make setup-hooks` installs a real `pre-commit` file under `.git/hooks/`; `php-coverage-percent.sh` works with colored PHPUnit output.

#### Breaking Changes

None for bundle runtime configuration. If you maintain a **fork of the demos**, refresh `.env` / `.env.example` from this release and remove any reliance on exposing MySQL on the host.

#### Configuration Changes

None required for `nowo_password_policy` YAML in your application.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite.

---

### Upgrading to 0.0.9

**Release Date**: 2026-03-16

#### What's New

- **Logging System**: Configurable logging for password expiry, reuse attempts, history creation and route errors (integrated with Symfony’s `LoggerInterface`).
- **Symfony Events**: New bundle events (`PasswordExpiredEvent`, `PasswordHistoryCreatedEvent`, `PasswordChangedEvent`, `PasswordReuseAttemptedEvent`) for extending behaviour in your application.
- **Performance Cache**: Optional cache for password expiry checks (using `cache.app`) with TTL and automatic invalidation when the password changes.
- **Multiple Entities Validation**: Stronger validation of `reset_password_route_name`, notified routes and duplicate route conflicts when configuring multiple entities.
- **Documentation & coverage**: Updated docs (configuration, events) and **100% line coverage** across bundle `src/` classes.

#### Breaking Changes

None. This is a backward‑compatible feature release.

#### Configuration Changes

No required configuration changes if you already followed the configuration for previous versions.

You can optionally:

- Enable logging (if not already enabled) and configure `log_level`.
- Enable caching for expiry checks with `enable_cache: true` and `cache_ttl`.

See `docs/CONFIGURATION.md` and `docs/EVENTS.md` for examples.

#### Upgrade Steps

1. Update the bundle:

   ```bash
   composer update nowo-tech/password-policy-bundle
   ```

2. Clear cache:

   ```bash
   php bin/console cache:clear
   ```

3. Run your test suite and ensure password expiry, history and validation flows still behave as expected.

---

### Upgrading to 0.0.8

**Release Date**: 2025-03-11

#### What's New

- **Tests**: All tests pass with PHP 8.1+ and Symfony 6.4 / 7 / 8; user mocks comply with `TokenInterface::getUser()` return type (`?UserInterface`).
- **PHPStan**: Level 8 with 0 errors; mock properties use intersection types in docblocks for correct static analysis.
- **CI**: Release workflow improvements (changelog extraction, `body_path` for release notes).

#### Breaking Changes

None. Backward-compatible release.

#### Upgrade Steps

1. Update the bundle: `composer update nowo-tech/password-policy-bundle`
2. Clear cache: `php bin/console cache:clear`

---

### Upgrading to 0.0.6

**Release Date**: 2025-03-10

#### What's New

- **Demo and documentation**: Login and cache fixes for Symfony 8 demo, new README screenshots, `make cache-clear` in demos
- **PHPStan**: Level 8 with 0 errors; Mockery extension and Symfony dev deps; all fixes in code (no exclusions)
- **Demo Symfony 8**: Doctrine `server_version` 8.0, PHP `intl` in Docker, optional cache clear on dev startup
- **PasswordExpiryListener**: Token storage is now injected via constructor (`TokenStorageInterface` as second argument). Normal apps using the bundle’s DI do not need changes.

#### Breaking Changes

None. Backward-compatible release.

#### Upgrade Steps

1. Update the bundle: `composer update nowo-tech/password-policy-bundle`
2. Clear cache: `php bin/console cache:clear`

No configuration or code changes required. If you instantiate `PasswordExpiryListener` yourself (e.g. in tests), add `TokenStorageInterface` as the second constructor argument after `PasswordExpiryServiceInterface`.

---

### Upgrading to 0.0.5

**Release Date**: 2025-12-17

#### What's New

- **Enhanced Password Reuse Detection**: Completely rewritten password verification logic for better reliability
  - More robust handling of different hash algorithms
  - Better error handling and fallback mechanisms
  - Improved compatibility with Symfony's password hashers
- **Password Extension Detection**: New feature to prevent users from using extensions of old passwords
  - Detects when users add numbers or characters to their old passwords
  - Configurable per entity or per field
  - Separate error messages for exact matches vs extensions
- **Improved Demo Projects**: Fixed structure issues in demo projects
  - Controllers and forms now in correct locations
  - Updated constraint syntax for Symfony 7/8 compatibility

#### Breaking Changes

None. This is a backward-compatible enhancement release.

#### Configuration Changes

**New Optional Configuration Options**:

You can now enable password extension detection per entity:

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            # ... existing configuration ...
            detect_password_extensions: true  # NEW: Enable extension detection
            extension_min_length: 4           # NEW: Minimum length for extension detection (default: 4)
```

**Default Behavior**: 
- `detect_password_extensions` defaults to `false` (disabled by default)
- `extension_min_length` defaults to `4`
- If not specified, extension detection is disabled, maintaining backward compatibility

#### Code Changes Required

**Optional**: If you want to enable extension detection for specific fields, you can use constraint attributes:

```php
use Nowo\PasswordPolicyBundle\Validator\PasswordPolicy;

class User
{
    /**
     * @PasswordPolicy(
     *     detectExtensions=true,
     *     extensionMinLength=4,
     *     extensionMessage="Cannot use an extension of an old password"
     * )
     */
    private ?string $plainPassword = null;
}
```

**No code changes required** if you don't want to use extension detection.

#### Upgrade Steps

1. **Update composer.json**:
   ```bash
   composer require nowo-tech/password-policy-bundle:^0.0.5
   ```

2. **Update your configuration** (optional):
   If you want to enable password extension detection, add the new options to your configuration:
   ```yaml
   nowo_password_policy:
       entities:
           App\Entity\User:
               detect_password_extensions: true
               extension_min_length: 4
   ```

3. **Clear cache**:
   ```bash
   php bin/console cache:clear
   ```

4. **Verify installation**:
   Check that your configuration is valid:
   ```bash
   php bin/console debug:config nowo_password_policy
   ```

#### Migration Notes

- **No database changes required**: This version does not require any database migrations
- **No code changes required**: Existing code will continue to work without modifications
- **Optional feature**: Extension detection is disabled by default, so existing behavior is preserved
- **Improved reliability**: Password reuse detection is now more reliable and should work better with different hash algorithms

---

### Upgrading to 0.0.4

**Release Date**: 2025-12-17

#### What's New

- **PHP 8 Attribute Fix**: Fixed `PasswordPolicy` constraint to properly work as PHP 8 attribute
- **Demo Route Fixes**: Fixed route name references in demo templates
- **Improved Demo Styling**: Enhanced visual styling for use cases pages
- **Password Reuse Detection**: Improved password reuse detection with better algorithm support
- **Symfony Compatibility**: Fixed Request API usage for Symfony 6, 7, and 8 compatibility
- **Password History Management**: Added `removePasswordHistory()` method to interface

#### Breaking Changes

None. This is a bug fix and enhancement release.

#### Configuration Changes

No configuration changes required.

#### Code Changes Required

**Important**: If you have entities implementing `HasPasswordPolicyInterface`, you must add the `removePasswordHistory()` method:

```php
use Nowo\PasswordPolicyBundle\Model\PasswordHistoryInterface;

public function removePasswordHistory(PasswordHistoryInterface $passwordHistory): static
{
    if ($this->passwordHistory->contains($passwordHistory)) {
        $this->passwordHistory->removeElement($passwordHistory);
    }
    return $this;
}
```

This method is required for the bundle to properly manage password history limits.

#### Upgrade Steps

1. **Update composer.json**:
   ```bash
   composer require nowo-tech/password-policy-bundle:^0.0.4
   ```

2. **Clear cache**:
   ```bash
   php bin/console cache:clear
   ```

3. **Verify installation**:
   Check that your configuration is valid:
   ```bash
   php bin/console debug:config nowo_password_policy
   ```

#### Migration Notes

- **No code changes required**: Existing code will continue to work without modifications
- **No database changes required**: This version does not require any database migrations
- **Bug fix only**: This release fixes issues with PHP 8 attribute support and demo route references

---

### Upgrading to 0.0.3

**Release Date**: 2025-12-17

#### What's New

- **Comprehensive Demo Use Cases System**: New demonstration system in all demo projects
- **Refactored Demo Templates**: Improved template structure with base templates and reusable partials
- **Enhanced Configuration**: Added `redirect_on_expiry` option and improved logging configuration
- **Documentation Fixes**: Fixed duplicate sections in CHANGELOG.md and CONFIGURATION.md

#### Breaking Changes

None. This is a backward-compatible release.

#### Configuration Changes

**New Optional Configuration Option**:

The `redirect_on_expiry` option has been added to `expiry_listener` configuration:

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            # ... existing configuration ...
    expiry_listener:
        priority: 0
        redirect_on_expiry: false  # NEW: Set to true to enable automatic redirection
        error_msg:
            # ... existing configuration ...
```

**Default Behavior**: If not specified, `redirect_on_expiry` defaults to `false`, maintaining backward compatibility.

#### Upgrade Steps

1. **Update composer.json**:
   ```bash
   composer require nowo-tech/password-policy-bundle:^0.0.3
   ```

2. **Update your configuration** (optional):
   If you want to enable automatic redirection when passwords expire, add the new option:
   ```yaml
   nowo_password_policy:
       expiry_listener:
           redirect_on_expiry: true  # Enable automatic redirection
   ```

3. **Clear cache**:
   ```bash
   php bin/console cache:clear
   ```

4. **Verify installation**:
   Check that your configuration is valid:
   ```bash
   php bin/console debug:config nowo_password_policy
   ```

#### Migration Notes

- **No database changes required**: This version does not require any database migrations
- **No code changes required**: Existing code will continue to work without modifications
- **Optional feature**: The new `redirect_on_expiry` option is optional and disabled by default

---

### Upgrading to 0.0.2

**Release Date**: 2025-12-16

#### What's New

- **Logging System**: Complete logging implementation for important bundle events
- **Symfony Events**: Custom events system for extensibility
- **Cache System**: Optional caching for password expiry checks
- **Multiple Entities Support**: Enhanced validation and documentation
- **Critical Bug Fixes**: Fixed several critical issues

#### Breaking Changes

None. This is a backward-compatible release.

#### Configuration Changes

**New Optional Configuration Options**:

1. **Logging Configuration**:
   ```yaml
   nowo_password_policy:
       enable_logging: true  # NEW: Enable/disable logging
       log_level: info       # NEW: Logging level (debug, info, notice, warning, error)
   ```

2. **Cache Configuration**:
   ```yaml
   nowo_password_policy:
       enable_cache: true    # NEW: Enable caching for password expiry checks
       cache_ttl: 3600       # NEW: Cache time-to-live in seconds
   ```

**Default Behavior**: 
- `enable_logging` defaults to `true`
- `log_level` defaults to `info`
- `enable_cache` defaults to `false`
- `cache_ttl` defaults to `3600` seconds

#### Upgrade Steps

1. **Update composer.json**:
   ```bash
   composer require nowo-tech/password-policy-bundle:^0.0.2
   ```

2. **Update your configuration** (optional):
   Add logging and cache configuration if desired:
   ```yaml
   nowo_password_policy:
       enable_logging: true
       log_level: info
       # enable_cache: false  # Optional: enable for performance
       # cache_ttl: 3600
   ```

3. **Clear cache**:
   ```bash
   php bin/console cache:clear
   ```

4. **Verify installation**:
   ```bash
   php bin/console debug:config nowo_password_policy
   ```

#### Migration Notes

- **No database changes required**: This version does not require any database migrations
- **No code changes required**: Existing code will continue to work without modifications
- **Optional features**: All new features are optional and have sensible defaults

---

### Upgrading to 0.0.1

**Release Date**: Initial release

#### What's New

- Initial release of Password Policy Bundle
- Password history tracking
- Password expiry enforcement
- Configurable password policies per entity
- Doctrine lifecycle events integration
- Customizable expiry notifications and routes
- Validator constraint for password policy validation

#### Breaking Changes

N/A - This is the initial release.

#### Configuration

Basic configuration example:

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            password_field: password
            password_history_field: passwordHistory
            passwords_to_remember: 3
            expiry_days: 90
            reset_password_route_name: reset_password
            notified_routes:
                - dashboard
                - profile
            excluded_notified_routes:
                - login
                - logout
    expiry_listener:
        priority: 0
        error_msg:
            text:
                title: nowo_password_policy.title
                message: nowo_password_policy.message
            type: error
```

---

## Troubleshooting Upgrades

### Common Issues

#### Issue: "Unrecognized option" error after upgrade

**Solution**: Clear Symfony cache and update composer dependencies:
```bash
php bin/console cache:clear
composer update nowo-tech/password-policy-bundle
```

#### Issue: Configuration validation errors

**Solution**: Check your configuration against the latest documentation:
```bash
php bin/console debug:config nowo_password_policy
```

#### Issue: Services not found after upgrade

**Solution**: Clear cache and rebuild container:
```bash
php bin/console cache:clear
php bin/console cache:warmup
```

### Getting Help

If you encounter issues during upgrade:

1. Check the [CHANGELOG.md](CHANGELOG.md) for known issues
2. Review the [CONFIGURATION.md](CONFIGURATION.md) for configuration examples
3. Open an issue on [GitHub](https://github.com/nowo-tech/PasswordPolicyBundle/issues)

---

## Version Compatibility

| Bundle Version | Symfony Version | PHP Version |
|---------------|-----------------|-------------|
| 1.2.0         | 6.0, 7.0, 7.4, 8.0, 8.1 | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 1.1.1         | 6.0, 7.0, 7.4, 8.0, 8.1 | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 1.1.0         | 6.0, 7.0, 7.4, 8.0, 8.1 | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 1.0.0         | 6.0, 7.0, 7.4, 8.0, 8.1 | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.14        | 6.0, 7.0, 7.4, 8.0, 8.1 | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.13        | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.12        | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.11        | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.10        | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.6         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.5         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.4         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.3         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.2         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |
| 0.0.1         | 6.0, 7.0, 8.0   | 8.1, 8.2, 8.3, 8.4, 8.5 |

---

## Notes

- Always test upgrades in a development environment first
- Keep backups of your configuration files
- Review breaking changes in the changelog before upgrading
- Some features may require additional Symfony components (e.g., cache, event dispatcher)
- The bundle maintains backward compatibility within major versions (1.x.x)

