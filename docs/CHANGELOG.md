# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[1.14.2] - 2026-12-31](#1142---2026-12-31)
- [[1.14.1] - 2026-12-13](#1141---2026-12-13)
- [[1.14.0] - 2026-11-19](#1140---2026-11-19)
- [[1.13.0] - 2026-11-14](#1130---2026-11-14)
- [[1.12.0] - 2026-11-13](#1120---2026-11-13)
- [[1.11.2] - 2026-11-12](#1112---2026-11-12)
- [[1.11.1] - 2026-11-12](#1111---2026-11-12)
- [[1.11.0] - 2026-11-11](#1110---2026-11-11)
- [[1.10.0] - 2026-11-10](#1100---2026-11-10)
- [[1.9.0] - 2026-10-29](#190---2026-10-29)
- [[1.8.0] - 2026-10-28](#180---2026-10-28)
- [[1.7.0] - 2026-10-21](#170---2026-10-21)
- [[1.6.1] - 2026-10-13](#161---2026-10-13)
- [[1.6.0] - 2026-10-13](#160---2026-10-13)
- [[1.5.0] - 2026-10-13](#150---2026-10-13)
- [[1.4.8] - 2026-10-13](#148---2026-10-13)
- [[1.4.7] - 2026-10-09](#147---2026-10-09)
- [[1.4.6] - 2026-09-28](#146---2026-09-28)
- [[1.4.5] - 2026-09-27](#145---2026-09-27)
- [[1.4.4] - 2026-09-24](#144---2026-09-24)
- [[1.4.3] - 2026-08-24](#143---2026-08-24)
- [[1.4.2] - 2026-08-19](#142---2026-08-19)
- [[1.4.1] - 2026-08-18](#141---2026-08-18)
- [[1.4.0] - 2026-07-29](#140---2026-07-29)
- [[1.3.0] - 2026-07-22](#130---2026-07-22)
- [[1.2.3] - 2026-07-16](#123---2026-07-16)
- [[1.2.2] - 2026-07-16](#122---2026-07-16)
- [[1.2.1] - 2026-07-15](#121---2026-07-15)
- [[1.2.0] - 2026-07-15](#120---2026-07-15)
- [[1.1.1] - 2026-07-14](#111---2026-07-14)
- [[1.1.0] - 2026-07-09](#110---2026-07-09)
- [[1.0.0] - 2026-06-23](#100---2026-06-23)
- [[0.0.14] - 2026-06-23](#0014---2026-06-23)
- [[0.0.13] - 2026-04-17](#0013---2026-04-17)
- [[0.0.12] - 2026-04-17](#0012---2026-04-17)
- [[0.0.11] - 2026-04-15](#0011---2026-04-15)
- [[0.0.10] - 2026-04-15](#0010---2026-04-15)
- [[0.0.9] - 2026-03-16](#009---2026-03-16)
- [[0.0.8] - 2025-03-11](#008---2025-03-11)
- [[0.0.6] - 2025-03-10](#006---2025-03-10)
- [[0.0.5] - 2025-12-17](#005---2025-12-17)
- [[0.0.4] - 2025-12-17](#004---2025-12-17)
- [[0.0.3] - 2025-12-17](#003---2025-12-17)
- [[0.0.2] - 2025-12-16](#002---2025-12-16)
- [[0.0.1] - 2025-12-15](#001---2025-12-15)

## [Unreleased]

## [1.14.2] - 2026-12-31

### Fixed

- **`entities.<class>.passwords_to_remember` follows an environment variable** (`%env(int:NAME)%`) everywhere, with the rules of
  a literal: empty is the default (3), and the value must be a whole number. Before, the validator counted the variable as
  `0`. Text that is not a whole number, now also `0.5`, is an error that names the option, at every save through Doctrine: also a
  login that saves something. See [UPGRADING](UPGRADING.md#to-1142).
- **`expire_when_never_changed` given as an environment variable** follows it at run time. Before, it counted as `true` or the
  build stopped.

### Deprecated

- A number below 0 in `entities.<class>.passwords_to_remember`. It works as before and triggers a deprecation: when the
  container is built for a literal, when the value is read for an environment variable. 2.0 refuses it. Read [UPGRADING](UPGRADING.md#to-1142) before you write `0`: it also deletes the
  stored password history.

[1.14.2]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.14.2

## [1.14.1] - 2026-12-13

### Changed

- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.
- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (stable Symfony 8.2.0).
- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own masthead, hand-written flashes and note boxes are replaced by the shell, page headers and section cards, and the demo flash messages are plain text. Demo only, no bundle change.
- Requires `nowo-tech/transaction-doctrine` ^1.8.1 (fixes GHSA-9wh3-m3m5-jffx and GHSA-65w2-9r4h-848g).
- Demo: Symfony 8.2.

[1.14.1]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.14.1

## [1.14.0] - 2026-11-19

### Added

- `password_change_lock` (per entity, default `true`, REQ-RUNTIME-003): the history listener locks the subject's row inside the host's flush (`preUpdate`; `FOR NO KEY UPDATE` on PostgreSQL, `FOR UPDATE` on MySQL / MariaDB) and fails the flush with the new `PasswordChangeConflictException` when another request changed the stored password after this one loaded it. The exception implements transaction-doctrine's `LockConflictExceptionInterface`: with its Symfony bundle the host answers 409 + `Retry-After` + `X-Conflict-Code: CONFLICT_001` (`CONFLICT_002` when the request already committed something)
- The worker boundary listener replaces, through the Doctrine registry, an entity manager that a failed password-changing flush closed (conflict, deadlock, lock-wait timeout), so a double-submitted password change cannot break a FrankenPHP worker running without kernel reset; open managers are never touched (audit UK-PP-1)
- `docs/CONCURRENCY.md`: write-path table, conflict codes, host options and residual risks (REQ-RUNTIME-003)
- Two-connection race tests on MySQL 8.4, MariaDB 11.4 and PostgreSQL 16 (`PasswordChangeRaceDoctrineTest`); CI "Doctrine integration - mariadb" cell and the "Dependency floor (nowo-tech/transaction-* lowest, demo lock)" job with `.scripts/check-demo-lock.py`

### Changed

- Requires `nowo-tech/transaction-doctrine` ^1.6 (for `LockConflictExceptionInterface`; no runner, middleware or connection wrapping is registered)
- CI "Doctrine integration - postgres" runs PostgreSQL 16 (was 17), the REQ-RUNTIME-003 baseline

- Demo `.gitignore` ignores `/.pnpm-store` (REQ-GITIGNORE-003)
- Dependabot watches the demo Playwright `e2e/` npm manifest (REQ-GH-002)
- Spec Kit: the 43 `src/` files added since the baseline review are mapped in `code-inventory.md`, with four new area requirements in `spec.md` (REQ-SPECKIT-001 / REQ-SPECKIT-003)

### Fixed

- Two concurrent password changes of one user: the later commit overwrote the earlier one, whose new password never reached the history (it could be set again at once, and both changes recorded the same old hash, pushing an older password out of the `passwords_to_remember` window early). The later flush now fails with `PasswordChangeConflictException` and writes nothing (REQ-RUNTIME-003)

[1.14.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.14.0

## [1.13.0] - 2026-11-14

Target 1.13.0 (minor: an event is dispatched in one more case and entity accessors are deprecated; no default changes).

### Added

- The `PasswordPolicy` validator also dispatches the scalar `PasswordReuseDetectedEvent` for an **entity** (a
  `HasPasswordPolicyInterface` object), right after `PasswordReuseAttemptedEvent`: subject class and id, match type
  (`exact`, `current`, `extension`) and the date the matching password was used. Before, only read-only subjects got
  it. Every entity event now has a scalar twin dispatched alongside (REQ-ARCH-001 rule 4).

### Deprecated

- Entity accessors of the entity events, removed in 2.0 (REQ-ARCH-001 rules 3 and 4; `HasPasswordPolicyInterface`
  exposes a Doctrine `Collection`): `getUser()` on `PasswordChangedEvent`, `PasswordHistoryCreatedEvent`,
  `PasswordReuseAttemptedEvent` and `PasswordExpiredEvent` (use `getSubjectClass()` / `getSubjectId()` or the scalar
  twin), and `getPasswordHistory()` on `PasswordHistoryCreatedEvent` and `PasswordReuseAttemptedEvent` (use
  `PasswordChangeRecordedEvent` / `PasswordReuseDetectedEvent`). Docblock deprecations only: no runtime notice, the
  events and their timing are unchanged.

[1.13.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.13.0

## [1.12.0] - 2026-11-13

### Added

- `Service\PasswordExpiryCheckerInterface` (`isSubjectPasswordExpired()`, `invalidateSubjectCache()`), implemented by `PasswordExpiryService`: password expiry of a read-only `PasswordPolicySubjectInterface`, no entity or token needed; same rules and cache as the entity check (REQ-ARCH-001 rules 1 and 4).
- `Subject\CurrentPasswordPolicySubjectProviderInterface` SPI with `NullCurrentPasswordPolicySubjectProvider` (default: unchanged, only entity users are checked) and the opt-in `TokenPasswordPolicySubjectProvider`: the expiry listener and `PasswordExpiryService::isPasswordExpired()` / route lookups check a non-entity security user through its read-only subject.
- `nowo_password_policy.entities` accepts a class that implements `PasswordPolicySubjectInterface` instead of `HasPasswordPolicyInterface`, and, with `history_listener: false`, a plain domain class that implements neither (as CONFIGURATION already documented): the expiry configuration no longer throws for them (`PasswordExpiryConfiguration` takes an optional `$anySubjectClass`).
- `Event\PasswordExpiryDetectedEvent` (scalar subject class / id, route, redirect flag): dispatched by the expiry listener for entity users (after `PasswordExpiredEvent`) and for provider subjects.
- Doctrine XML host test: plain-PHP user and history classes mapped in XML (no attribute, base class or trait) with the default history listener, events after commit, nothing on a failed flush.
- `docs/ARCHITECTURE.md`: public surface, ports and extension points, events and the unit of work, standard Symfony and DDD host wiring.

### Changed

- REQ-ARCH-001 rule 7: the Doctrine history listener no longer dispatches `PasswordHistoryCreatedEvent` and `PasswordChangedEvent` inside `onFlush`; it dispatches them on `postFlush`, after the commit, in order with `PasswordChangeRecordedEvent`. A flush that fails dispatches none of them. Same event classes and payloads; the history entry has its id by then. See UPGRADING.

### Changed

- Demo uses the UiKit base style and FormKit forms (REQ-DEMO-014/015).

[1.12.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.12.0

## [1.11.2] - 2026-11-12

Target: **1.11.2** (patch).

### Fixed

- Console boundary counter could leak or underflow in long-lived console processes (REQ-RUNTIME-002, audit NM, Low).
  `PasswordPolicyWorkerBoundaryListener` counted commands with `++` on `console.command` (4096) and `--` on
  `console.terminate` (-4096). A `console.terminate` listener in between that threw or stopped propagation (or a
  `console.error` listener that threw, so Symfony skipped `console.terminate`) left the depth above zero for the rest of
  the process, so the outermost command never cleared the password listeners again; a `console.command` listener above
  4096 that threw or stopped propagation skipped the `++` while the `--` still ran, so a nested command cleared the
  outer unit mid-run. The units of work are now tracked by the new internal `Worker\UnitOfWorkFrames`, fed at
  `PHP_INT_MAX` (audits NM and NL2-v, same design as PageBuilderKitBundle): one frame per console run keyed by the
  Command AND its input (a command that runs itself in-process is two frames), saving the outer Messenger / main-request
  state and restoring it when the frame is removed; a terminate removes its own frame and the nested frames above it, a
  terminate without a frame never removes another run's frame; `console.error` marks the frame as failing and a frame
  still failing (its error listener threw, so Symfony skipped `console.terminate`) is dropped at the next main request,
  message, command or worker stop; the in-flight main request is a depth (`kernel.request` → `kernel.finish_request`),
  so a nested main request does not end the outer one early, and the top-level `kernel.terminate` forgets a depth
  left behind when a throwing `kernel.exception` listener skipped `kernel.finish_request` (audit NR-c F2). Every handler drops such frames before writing its own flag (audit NL2-v2). The clears keep their priorities. HTTP and Messenger
  clears were already unconditional. `WorkerMessageSkipEvent` (only dispatched by `messenger:failed:retry`) also ends
  the message in flight. New `reset()` (not tagged `kernel.reset`) forgets the bookkeeping.

### Tests

- Real console `Application` runs in the kept-alive test kernel: a throwing terminate listener of a nested command, an
  unknown nested command, a nested `console.command` stopped above 4096, a self-recursive command whose error listener
  throws, an error listener at `PHP_INT_MIN` that throws, a throwing `WorkerMessageReceivedEvent` listener inside a
  command and a nested main request never clear the outer unit early and never keep the outermost command from
  clearing. Unit tests for `UnitOfWorkFrames`.

[1.11.2]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.11.2

## [1.11.1] - 2026-11-12

Target: **1.11.1** (patch).

### Fixed

- Worker state (REQ-RUNTIME-002): when a Doctrine flush failed after `onFlush`, `PasswordEntityListener` kept that
  flush's users (entity objects with their password hashes) and old hashes in the shared listener until the next flush
  or `kernel.reset`, because `postFlush` never ran. They were never announced or reused (the next flush clears them
  first), but they stayed in memory across units of work. The new `PasswordPolicyWorkerBoundaryListener` (registered
  by the bundle) clears every already-built password listener at the main `kernel.request`, `kernel.terminate`,
  Messenger `WorkerMessageReceivedEvent` / `WorkerMessageHandledEvent` / `WorkerMessageFailedEvent`, and
  `console.terminate` of the outermost command only, outside any Messenger message or HTTP request (a depth counter
  plus in-flight message and request flags keep a command run in-process from another command, a message handler or
  a controller from clearing the outer unit mid-flush). The listeners stay `ResetInterface` / `kernel.reset`; the boundary
  only reaches already-built listeners (`IGNORE_ON_UNINITIALIZED_REFERENCE`). Precondition: only where the services
  resetter does not run between units: a host that removes, replaces or bypasses `services_resetter` (or drives
  `http_kernel` directly), Messenger consumers started with `--no-reset`, and long-running console commands. With the
  stock kernel (`FRANKENPHP_RESET_KERNEL=false` included) `kernel.reset` already cleared them before each request.
  Affected: the old-hash keys since 1.4.4, the user objects since 1.10.0, up to 1.11.0.

### Changed

- Worker test beyond the GDPR port: `PasswordPolicyKernelWorkerBoundaryTest` boots one kernel and sends 1,000
  requests through `http_kernel` (no services resetter) with a failed flush of two users in alternation before each,
  and checks the Messenger and nested console boundaries and flat memory.
- `symfony/messenger` added to `require-dev` (tests and static analysis of the optional Messenger boundary).
- `docs/FRANKENPHP-WORKER-AUDIT.md` refreshed to v1.11.1 (W-06, worker tests, host Doctrine rule).

[1.11.1]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.11.1

## [1.11.0] - 2026-11-11

### Behaviour change

- With nowo-tech/user-kit-bundle installed, a plain update makes UserKit's account erasure **delete the user's password
  history** (and the cache expiry flash throttle entry), and adds a `password_history` section to UserKit's export. If you
  must keep that history, or your application already exports a `password_history` section (UserKit throws
  `LogicException` on a duplicate section key), set `nowo_password_policy.personal_data.enabled: false` or remove your
  own provider. See UPGRADING.

### Added

- GDPR personal-data ports (`Nowo\PasswordPolicyBundle\PersonalData`): `PasswordPolicyPersonalDataEraserInterface`
  (deletes the subject's password history rows and its cache expiry flash throttle entry; idempotent, byte-exact
  subject matching, joins the caller's transaction, never flushes) and `PasswordPolicyPersonalDataExporterInterface`
  (change dates only, never hashes), the `PasswordPolicyPersonalDataSubject` value object, `PasswordPolicyErasureResult`
  and `PasswordPolicyPersonalDataErasedEvent` (dispatched after the port's own commit only).
- `ErasablePasswordHistoryRepositoryInterface` (`removeAll()`), implemented by the default Doctrine history adapter
  (DQL delete by primary key in batches of 500, owner and id re-checked in PHP).
- `ForgettableExpiryFlashThrottleStorageInterface`, implemented by the cache throttle storage.
- UserKit bridge: with nowo-tech/user-kit-bundle installed, the `password_history` eraser (priority 100, before the
  host identity eraser) and export provider (priority 60) register automatically. The eraser is not registered when
  the aliased history adapter does not implement `ErasablePasswordHistoryRepositoryInterface` (compiler pass
  `UserKitEraserErasableHistoryPass`, reason written to the container compilation log); the port then logs an `error`.
- Configuration: `personal_data.enabled` (default `true`) and `personal_data.subject_resolver`
  (`PasswordPolicyPersonalDataSubjectResolverInterface` SPI).
- Tests on SQLite, MySQL and PostgreSQL (`DATABASE_URL`), with a worker-mode run of 1,000 alternating subjects.

[1.11.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.11.0

## [1.10.0] - 2026-11-10

Target 1.10.0 — DDD / hexagonal ports: history repository + recorder, `#[PasswordPolicy]` on commands/DTOs, read-only
subject, scalar events. Defaults unchanged. See [UPGRADING](UPGRADING.md#to-1100).

### Security

- **Reuse checks failed open for long or NUL-containing bcrypt passwords** (affects 1.5.0–1.9.0, entity path).
  Symfony's `auto` / `bcrypt` `NativePasswordHasher` stores a password longer than 72 bytes or containing a NUL byte
  as `bcrypt(base64(sha512(password)))`; since 1.5.0 the history, current-password and extension checks answered
  `$2y$` hashes with `password_verify()` alone and never matched them, so such users could reuse their passwords.
  Both the entity path (`PasswordPolicyService`) and the new `DefaultPasswordHashVerifier` now retry with the
  pre-hashed form (audit JZ-M1).

### Added

- `History\PasswordHistoryRepositoryInterface` port (`findRecent()`, `add()`, `prune()` by subject class + string id)
  with the default `DoctrinePasswordHistoryRepository` (the entity's history association, the data the `onFlush`
  listener writes), and `History\PasswordHistoryRecorderInterface` / `PasswordHistoryRecorder` for hosts that record
  the history from their own use case.
- Per-entity option `history_listener` (default `true`): `false` skips the Doctrine `onFlush` listener for that class,
  which then does not have to implement `HasPasswordPolicyInterface`.
- Read-only subject: `Model\PasswordPolicySubjectInterface` (no Doctrine `Collection`, no `DateTime` setters) and the
  immutable `PasswordPolicySubject` (`fromEntity()`), plus `PasswordHistoryEntry` and `PasswordReuseMatch`.
  `HasPasswordPolicyInterface` is unchanged.
- `#[PasswordPolicy]` on a command/DTO: when the validated object is not the entity, the validator asks
  `Subject\PasswordPolicySubjectResolverInterface` (default: the object itself, or `PasswordPolicySubjectAwareInterface`);
  a resolved entity is checked as before, a read-only subject through `Subject\PasswordReuseCheckerInterface` and
  `Subject\PasswordHashVerifierInterface` (no entity clone or `setPassword()`).
- Scalar events: `PasswordChangeRecordedEvent` (dispatched by the Doctrine listener on `postFlush`, after the flush
  committed, and by the recorder) and `PasswordReuseDetectedEvent` (read-only subject validations). The existing
  events gain `getSubjectClass()` / `getSubjectId()`.

### Fixed

- Extension detection threw a `TypeError` (HTTP 500 with `detect_password_extensions`, no bypass; 1.2.0–1.9.0) when a
  stripped base password was all digits (e.g. `12345!`): PHP turned the candidate into an integer array key.
  Candidates are now always strings.
- The read-only subject checker and the recorder resolve the subject class to its configured key (proxy prefix,
  subclasses) and throw `ConfigurationException` for an unconfigured class instead of applying default settings
  (which could prune history rows to 3).

### Changed

- `PasswordHistoryTrait`: docblock explains that its Doctrine annotations are only read by the ORM 2 annotation driver
  (kept for BC) and how to map the history entity with attributes / XML / ORM 3. No mapping change.

### Docs

- USAGE: new section "Using it from a DDD / hexagonal application" (where the bundle sits in a hexagonal host, the ports, events and DTOs to build an anti-corruption layer on, and the known limitations); updated for the 1.10.0 ports. CONFIGURATION: `history_listener`. EVENTS: the scalar events and accessors.

[1.10.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.10.0

## [1.9.0] - 2026-10-29

PasswordPolicy: new users get passwordChangedAt; opt-in expire_when_never_changed. See [UPGRADING](UPGRADING.md#to-190).

### Security

- **Passwords of new users expire.** `passwordChangedAt` was only set when an existing entity changed its password;
  entities created with an IDENTITY id are not in the identity map during `onFlush`, so a new user had a null date and
  their password never expired. `PasswordEntityListener` now stamps `passwordChangedAt` on scheduled insertions when it
  is null (SEC-004 re-audit L1, 2026-10-29).

### Added

- `expire_when_never_changed` (default `false`): treat a null `passwordChangedAt` as expired (fail closed). Back-fill
  existing rows first (see UPGRADING); the default becomes `true` in 2.0.

[1.9.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.9.0

## [1.8.0] - 2026-10-28

PasswordPolicy: user identifiers are pseudonymised in logs; the reuse check is bounded by passwords_to_remember. See [UPGRADING](UPGRADING.md#to-180).

### Security

- **User identifiers are pseudonymised in logs.** Reuse / extension attempts and expiry redirects logged the raw
  `getUserIdentifier()` (usually the e-mail). `user_identifier` now holds `sha256:` + 16 hex characters of its SHA-256
  (`Util\LogIdentifier`); `user_id` is unchanged.

### Fixed

- **Reuse check is bounded by `passwords_to_remember`.** `getHistoryByPassword()` and `getHistoryByPasswordExtension()`
  verified every stored history entry (one bcrypt/argon2 check each). History is trimmed only on a password change, so
  a lowered limit or imported rows made validation cost grow with the table. Only the newest `passwords_to_remember`
  entries of the entity class are checked now (also the documented semantics).

### Changed

- Demo: the login page (`App\Form\LoginType`: flat `_username` / `_password`, `_csrf_token` with token id `authenticate`) and the user-list delete buttons (`App\Form\CsrfOnlyType`, token id `delete{id}`, same confirm prompt) render through Symfony Form Types with `form_start` / child loop / `form_end`; `user_delete` validates with `handleRequest` + `isValid()` (REQ-TWIG-005).
- **Developer tooling (REQ-MAKE-002):** `make release-check` runs the full REQ-MAKE-002 chain in order (ensure-up, co-author and open-PR gates, composer-sync, cs-fix, cs-check, rector-dry, phpstan, igor, validate-translations, test-coverage, demo release-check). New `make check-no-raw-html-form` target (`.scripts/check-no-raw-html-form.sh`, REQ-TWIG-005) fails on raw `<form>` / `<input>` / `<textarea>` / `<select>` in demo templates and runs in the chain after `check-open-prs`. `check-twig-extra` does not apply (no bundle Twig views).
- Demo: the user create/edit and change-password templates render their forms through the child loop instead of hard-coded `form_label` / `form_widget` / `form_errors` per field; the `.form-group` wrapper moves to `row_attr` and the edit-page hint to the `help` option of the demo FormTypes (REQ-TWIG-003).

[1.8.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.8.0

## [1.7.0] - 2026-10-21

Security guide, clock-based expiry flash throttle, release-check gates, single Flex recipe tree, demo fixes. See [UPGRADING](UPGRADING.md#to-170).

### Changed

- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19).
- `PasswordExpiryListener` takes an optional `Psr\Clock\ClockInterface` (last constructor argument, wired to the `clock` service) for the flash throttle instead of `time()` (REQ-DI-001); the dead `#[AsEventListener]` attribute is removed — the extension registers the listener with the configurable priority (REQ-SF-003).
- `docs/SECURITY.md` is now the technical security guide (scope, attack surface, threat model, mitigations, logging policy, dependencies, exposure) next to the disclosure policy (REQ-SEC-001 / REQ-OBS-001).
- Rector targets the PHP 8.2 floor (`withPhpSets(php82: true)`, REQ-CS-003); applied: `PasswordExpiryConfiguration` and the two flash throttle storages are `final readonly` classes.
- `release-check` runs sequentially from `ensure-up` and adds `check-open-prs` and `validate-translations`; `validate-translations` checks key parity across all 37 shipped locales (REQ-MAKE-002 / REQ-MAKE-004).
- Single Flex recipe tree under `.symfony/recipe/` (the duplicate `.symfony/recipes/` copy is merged into it) (REQ-RECIPE-001).
- `composer.json`: author e-mail `hectorfranco@nowo.tech`, `support.docs` added (REQ-PKG-004).
- New `Demo smoke` workflow (`make demo-smoke`, tags / weekly / manual) (REQ-TEST-011).
- `docs/USAGE.md` documents the intentionally non-final extension points (REQ-PHP-001).

### Fixed

- Igor worker audit passes: the transient `CurrentPasswordHistory` setters carry a justified `@igor-ignore` (REQ-CS-008).
- README demo paragraph described the old `APP_ENV=dev` Caddyfile swap; it now documents `FRANKENPHP_MODE` (REQ-DEMO-008).
- `.scripts/check-no-cursor-coauthor.sh` also runs inside git worktrees (`.git` file instead of directory).
- `make validate-translations` failed with a PHP parse error (Make expanded `$f` inside the inline script); it now parses every catalogue.
- Demo: `make up` installs Composer dependencies in a one-off container before FrankenPHP starts (a fresh checkout crash-looped the worker), `up-symfony8` delegates to it instead of stopping whatever container held the demo port, the smoke follows redirects, and the duplicated `release-check` target is removed (REQ-TEST-011).
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- Documentation: wave-1 REQ compliance — README GitHub stars and Coverage badges, documentation list order (PSR/examples under Additional documentation), de-duplicated CODEOWNERS, CONTRIBUTING Cursor Agent queue settings (REQ-IDE-006), tables of contents on long docs (fixed emoji anchors), Spec Kit inventory refresh (72/72).

[1.7.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.7.0

## [1.6.1] - 2026-10-13

### Fixed

- **`PasswordPolicy` rejected named arguments**: the constraint had no constructor, so `#[PasswordPolicy(checkCurrentPassword: false)]` (the documented opt-out of the 1.6.0 current-password check) and `detectExtensions:` / `extensionMinLength:` / `message:` / `extensionMessage:` failed with "Unknown named parameter", and on Symfony 8 an options array was silently ignored. The constraint now has a `#[HasNamedArguments]` constructor; the legacy options array still works where Symfony supports it.
- README: PHP requirement corrected to `>=8.2 <8.6` (matches `composer.json`); constraint example uses attribute named arguments.

[1.6.1]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.6.1

## [1.6.0] - 2026-10-13

### Fixed

- **`PasswordPolicy` accepted the current password as a "new" one**: the password in use only enters the history on the next change. The validator now also compares the new plain password with the entity's current hash (same message and `PASSWORD_IN_HISTORY` code; `PasswordReuseAttemptedEvent` carries a transient `CurrentPasswordHistory`). Opt out per constraint with `checkCurrentPassword = false` when the application hashes and sets the new password before validating.
- **Non-string values made the validator throw a `TypeError`**: `Stringable` values are cast, other types raise Symfony's `UnexpectedValueException` (reported as a type violation by the validator).
- **YAML `detect_password_extensions` / `extension_min_length` were ignored**: the constraint's `detectExtensions` / `extensionMinLength` defaulted to `false` / `4`, so the per-entity configuration fallback never applied. They now default to `null` (effective defaults unchanged: off, 4) and explicit constraint options still win.

### Changed

- Minimum Symfony version is now **6.4** (`^6.4 || ^7.0 || ^8.0`), the lowest version tested in CI.
- `docs/CONFIGURATION.md` documents `detect_password_extensions`, `extension_min_length` and the current-password check.

[1.6.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.6.0

## [1.5.0] - 2026-10-13

### Fixed

- **Events, logging and `enable_cache` were silently disabled in real applications**: the extension decided whether to inject `logger`, `event_dispatcher`, `cache.app` and `router` with `has()` inside `load()`, which runs on an isolated container and always returned false, so `null` was injected. They are now optional references resolved against the final container: `PasswordChangedEvent`, `PasswordExpiredEvent`, `PasswordHistoryCreatedEvent` and `PasswordReuseAttemptedEvent` are dispatched, `enable_logging` logs, and `enable_cache: true` caches the expiry status.
- **`flash_throttle_storage: cache` and `flash_throttle_storage_service` made the kernel fail to boot**: the extension checked `cache.app` / the custom service with `has()` inside `load()` and always threw a `ConfigurationException`. The services are now plain references; a missing service id is reported by the container when it is compiled.

### Changed

- `doctrine/orm`, `doctrine/collections`, `symfony/password-hasher` and `symfony/security-core` moved from `require-dev` to `require` (the bundle uses them at runtime).
- Password history checks no longer call the Symfony password hasher for hashes PHP recognises (`password_get_info()`: bcrypt, argon2i, argon2id): `password_verify()` already gave the final answer. Avoids up to N history entries × 36 extension candidates extra hash verifications; custom/legacy hash formats still use the hasher.

[1.5.0]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.5.0

## [1.4.8] - 2026-10-13

### Changed

- Development: `composer.json` pins `config.platform.php` to 8.2.0 so the committed lock stays installable on the minimum PHP; CI overrides the platform per matrix cell.

### Dependencies

- GitHub Actions: `actions/checkout` v6 → v7 and `codecov/codecov-action` v5 → v7 (#23, #24).
- `actions/cache` 5 → 6 (GitHub Actions; #22).
- `doctrine/orm` 3.7.4 → 3.7.5 (development lock; #25).

[1.4.8]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.4.8

## [1.4.7] - 2026-10-09

### Changed

- CI: bump `actions/github-script` to v9, `actions/stale` to v11, `softprops/action-gh-release` to v3.
- Dependencies (Dependabot + lock refresh): `doctrine/orm` 3.7.3, `nesbot/carbon` 3.14.2, Symfony 7.4.20; dev `igor-php/igor-php` 0.10, PHPStan 2.3.1 (+ phpunit extension 2.1.1), Rector 2.7.0, `nowo-tech/phpstan-frankenphp` 1.2.3.
- Demo (Symfony 8): `doctrine/orm` 3.7.4, `doctrine/dbal` 4.5.0, Twig 3.30.0, HotReloadBundle 1.5.5, TwigInspectorBundle 1.1.7; regenerated `config/reference.php`.

[1.4.7]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.4.7

## [1.4.6] - 2026-09-28

### Fixed

- CI: restore valid `sync-releases` workflow YAML so scheduled/release sync jobs parse correctly.

## [1.4.5] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

[1.4.5]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.4.5

## [1.4.4] - 2026-09-24

### Fixed

- **FrankenPHP worker mode (no kernel reset):** `PasswordEntityListener` clears its duplicate-history guard at the start of every flush, keys it by entity + old hash and stores only a flag; it also implements `ResetInterface` (`kernel.reset`). A retried password change or a second user with the same stored hash is no longer skipped, and history entities are no longer retained for the worker life (W-01, W-02).
- **FrankenPHP worker mode:** `PasswordPolicyValidator` no longer calls `Carbon::setLocale()` (process-wide); the `{{ days }}` text is localized on a local Carbon instance (W-03).
- **FrankenPHP worker mode:** `PasswordExpiryListener` ignores main requests that did not match a firewall, so a stale token left in the token storage cannot trigger flashes, redirects, `PasswordExpiredEvent` or logs for another user (W-04).

### Docs

- Worker audit report: [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md) (scenario B viable after remediation).
- Specs and configuration notes for `reset_kernel` false / no `services_resetter`.

### Changed

- **Demos:** Symfony 8 PHPUnit sets `KERNEL_CLASS` and `XDEBUG_MODE=coverage`; home smoke test expects redirect to login for anonymous `/home`.

### Notes

- **No configuration keys or constructor signatures changed.** Keep `expiry_listener.priority` at **8 or lower** (default `0`) and put `notified_routes` behind real firewalls (not `security: false`).

[1.4.4]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.4.4

## [1.4.3] - 2026-08-24

### Changed

- Raise minimum PHP to **8.2** and sync README badge (REQ-SF-001).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).
- **Style:** PHP CS Fixer alignment.

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.4.3]: https://github.com/nowo-tech/PasswordPolicyBundle/releases/tag/v1.4.3

## [1.4.2] - 2026-08-19

### Security

- **CI:** run `composer audit --locked` after dependency install (REQ-SEC / P3).

## [1.4.1] - 2026-08-18

### Changed

- **Demos:** pin `nowo-tech/hot-reload-bundle` to `^1.4` with FrankenPHP Mercure/`hot_reload` (`dev`/`test` only).

## [1.4.0] - 2026-07-29

### Added

- FrankenPHP Friendly banner (REQ-DOCS-017); `make demo-smoke` / `down-dev` (REQ-TEST-011, REQ-MAKE-007).
- PHPUnit `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` (REQ-SF-005).
- `FRANKENPHP_MODE` on the Symfony 8 demo; PHPStan FrankenPHP rulesets (REQ-DEMO-010, REQ-CS-005).
- Optional `Psr\Clock\ClockInterface` injection for expiry / history / validator time (REQ-DI-001).
- AI security audit section in [SECURITY.md](SECURITY.md) (REQ-SEC-004).

### Changed

- Demo Symfony 8 image bumped to FrankenPHP **PHP 8.5**.
- `release-check-demos` no longer swallows demo failures (`|| true` removed) (REQ-MAKE-003).
- Bundle / Extension / Configuration / core services marked `final` where Mockery allows; expiry listener uses `#[AsEventListener]` (REQ-PHP-001, REQ-SF-003). Listeners/services mocked as concrete classes stay non-`final`.
- Packagist keywords include `php` / `symfony-bundle`; GitHub About homepage + topics (REQ-DOCS-018 / REQ-PKG-004).
- Root Makefile prefers `docker compose` (V2) with V1 fallback; optional monorepo `update-deps` include (REQ-MAKE-009 / REQ-MAKE-010).

## [1.3.0] - 2026-07-22

### Changed

- **Translation domain (REQ-I18N-003)**: Domain renamed from `PasswordPolicyBundle` to `NowoPasswordPolicyBundle`. Translation files are now `src/Resources/translations/NowoPasswordPolicyBundle.{locale}.yaml`. YAML message keys under `nowo_password_policy` are unchanged.
- **Bundle class**: Canonical class is `Nowo\PasswordPolicyBundle\NowoPasswordPolicyBundle`. Register it in `config/bundles.php`. `PasswordPolicyBundle` remains as a deprecated `class_alias` for backward compatibility.
- **Documentation**: [USAGE.md](USAGE.md), [INSTALLATION.md](INSTALLATION.md), [README.md](../README.md), and [DEMO-FRANKENPHP.md](DEMO-FRANKENPHP.md) updated for the new domain and bundle class.

### Breaking Changes

- Applications that override translations under domain `PasswordPolicyBundle` must rename files/domain to `NowoPasswordPolicyBundle`.
- Explicit `->trans(..., [], 'PasswordPolicyBundle')` calls must use `'NowoPasswordPolicyBundle'`.

## [1.2.3] - 2026-07-16

### Removed

- **Demo projects**: Removed Symfony 6 and Symfony 7 demos (`demo/symfony6`, `demo/symfony7`). The Symfony 8 demo (`demo/symfony8`) remains as the reference demo.

### Changed

- **Documentation**: [CONFIGURATION.md](CONFIGURATION.md), [DEMO-FRANKENPHP.md](DEMO-FRANKENPHP.md), [CONTRIBUTING.md](CONTRIBUTING.md), and [demo/README.md](../demo/README.md) updated for the single Symfony 8 demo.

## [1.2.2] - 2026-07-16

### Added

- **CI — REQ-GIT-001**: New `git-hygiene` job in `.github/workflows/ci.yml` runs `check-no-cursor-coauthor` with full history (`fetch-depth: 0`).
- **History cleanup script**: `.scripts/strip-cursor-coauthor-from-history.sh` and `make strip-cursor-coauthor-from-history` to rewrite local branch messages when trailers are already present.
- **CI operator doc**: [GITHUB_CI.md](GITHUB_CI.md) documents REQ-GIT-001 adoption, CI wiring, and force-push recovery.
- **Tests**: Additional coverage for flash-throttle DI errors, invalid route patterns, and expiry flash subject keys / session-unavailable paths.
- **Hardening**: `PasswordExpiryListener` no longer throws when the request session is unavailable; expiry flash is skipped gracefully.
- **Cleanup**: Removed unreachable numeric-extension guard in `PasswordPolicyService` (max extension length is already 3 digits / 0–999).

### Changed

- **`check-no-cursor-coauthor.sh`**: Validates a bundle-local `.git`, refuses parent-monorepo checkouts, uses `--no-replace-objects`, and lists offending commits on failure.
- **Documentation**: [RELEASE.md](RELEASE.md) and [CONTRIBUTING.md](CONTRIBUTING.md) point to the CI hygiene check and cleanup flow; [README.md](../README.md) links [GITHUB_CI.md](GITHUB_CI.md).

## [1.2.1] - 2026-07-15

### Added

- **Code of Conduct**: [CODE_OF_CONDUCT.md](../CODE_OF_CONDUCT.md) at the repository root (Contributor Covenant 2.1).

### Changed

- **Documentation**: Root [README.md](../README.md) and [CONTRIBUTING.md](CONTRIBUTING.md) link to the Code of Conduct; enforcement contact aligned with [.github/SECURITY.md](../.github/SECURITY.md).

## [1.2.0] - 2026-07-15

### Added

- **Configurable expiry flash strategies**: `expiry_listener.flash_strategy` (`always`, `once_per_session`, `interval`, `never`) and `flash_interval_minutes` control how often the password expiry flash is added. Default remains `always` for backward compatibility.
- **Shared flash throttle storage**: `flash_throttle_storage` (`session` or `cache`) with optional Redis/Memcached via `flash_throttle_cache_service`, for FrankenPHP workers and Kubernetes multi-pod. Custom backends via `ExpiryFlashThrottleStorageInterface`.
- **Example configurations**: [docs/examples/expiry-flash-and-cache.yaml](examples/expiry-flash-and-cache.yaml) with session, Redis, Memcached, and custom storage recipes.

### Changed

- **Documentation**: [CONFIGURATION.md](CONFIGURATION.md) documents flash strategies, throttle storage, and FrankenPHP/Kubernetes guidance; [README.md](../README.md) lists new options and links to the examples file.
- **Demos**: Symfony 6/7/8 demo `nowo_password_policy.yaml` and `cache.yaml` include inline comments and optional Redis/Memcached pools for flash throttle testing.
- **Maintainer tooling**: `.githooks/commit-msg` strips accidental Cursor co-author trailers; `make setup-hooks` installs hooks; `make check-no-cursor-coauthor` runs in `release-check` (REQ-GIT-001).

## [1.1.1] - 2026-07-14

### Fixed

- **Extension detection performance**: `PasswordPolicyService::getHistoryByPasswordExtension()` deduplicates candidate base passwords and replaces 0–999 scan loops with bounded prefix/suffix extraction. Same behaviour when `detect_password_extensions` is enabled; runs only on password change validation, not on every HTTP request.

### Changed

- **Documentation — route configuration**: [CONFIGURATION.md](CONFIGURATION.md) adds [Route configuration recommendations](CONFIGURATION.md#route-configuration-recommendations) (literal routes, minimal `notified_routes`, exclusions for login/logout/reset/API). [USAGE.md](USAGE.md) and [README.md](../README.md) cross-link the guidance.
- **Documentation — validation cost**: [CONFIGURATION.md](CONFIGURATION.md#password-history) documents password-history verification and extension-detection cost on password change.

## [1.1.0] - 2026-07-09

### Added

- **GitHub Spec Kit baseline**: `.specify/` scaffolding, Cursor Agent skills (`.cursor/skills/speckit-*`), and `specs/001-baseline/` with full-product `spec.md` and `code-inventory.md` (100% of `src/` mapped).
- **Spec Kit operator manual**: New [SPEC-KIT.md](SPEC-KIT.md) (install, init, structure, Cursor workflow, maintainer checklist).

### Changed

- **Spec-driven development docs**: [SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md) documents three layers (Spec Kit baseline, product behavior, `REQ-*` traceability), refined user stories, and explicit scope note (history/expiry/reuse — not password complexity).
- **README**: Link to [SPEC-KIT.md](SPEC-KIT.md) in the documentation index.

### Fixed

- **Demo Docker images (Symfony 6 and 7)**: FrankenPHP images now install the PHP `intl` extension (aligned with Symfony 8 demo and Symfony recommendations).

## [1.0.0] - 2026-06-23

First stable release. The public API, configuration schema, and runtime behavior are unchanged from **0.0.14**; this version marks semver stability for production use.

### Fixed

- **Demo `update-deps` target**: Demo Makefiles (`symfony6`, `symfony7`, `symfony8`) now define `COMPOSE` and `SERVICE_PHP` before including the shared `Makefile.demo-update-deps.mk`, fixing `run: not found` when running `make update-deps` from the bundle or demo aggregator.

## [0.0.14] - 2026-06-23

### Added

- **CodeRabbit integration**: `.coderabbit.yaml` and GitHub Actions workflow for automated pull request reviews.
- **Spec-driven development**: New [SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md) with repository-local product spec and `REQ-*` traceability; linked from [ENGRAM.md](ENGRAM.md) and [README.md](../README.md).
- **Makefile `update-deps` targets**: Bundle and demo Makefiles include shared update-deps recipes (`REQ-MAKE-008`).

### Changed

- **CI matrix**: Symfony test matrix extended to 7.4 and 8.1 with PHP version exclusions aligned to Symfony requirements.
- **Demos**: Symfony 7 demo targets 7.4; Symfony 8 demo targets 8.1; per-demo Makefiles include `update-deps` includes.
- **README**: Symfony compatibility badge updated (6.0+, 7.4+, 8.0+, 8.1+).
- **Repository URLs**: Corrected GitHub links in `composer.json`, [CONTRIBUTING.md](CONTRIBUTING.md), and [UPGRADING.md](UPGRADING.md) (`PasswordPolicyBundle` canonical repo name).

### Fixed

- **PHP 8.4 deprecation (null array offset)**: `PasswordExpiryService` resolves entity configuration via `getEntityConfiguration()` and no longer uses `null` as an array key when there is no authenticated user. Fixes `Deprecated: Using null as an array offset is deprecated` triggered from `PasswordExpiryListener::isLockedRoute()` on anonymous requests.

## [0.0.13] - 2026-04-17

### Fixed

- **Duplicate expiry flashes across dashboard/API bursts**: `PasswordExpiryListener` now checks existing flash entries (`FlashBag::peek`) before adding a new one, so equivalent PasswordPolicy expiry messages are not duplicated when multiple requests hit in quick succession.
- **Dedup strategy hardening**: Combined request-scoped guard plus session flash dedup keeps behavior stable with FrankenPHP worker mode while avoiding repeated user-facing notifications.

## [0.0.12] - 2026-04-17

### Fixed

- **Password expiry flash duplication**: `PasswordExpiryListener` now guarantees that the expiry flash is added at most once per HTTP request, preventing repeated identical notifications during a single request lifecycle.
- **FrankenPHP compatibility**: The duplicate-guard is request-scoped (stored in request attributes), so it does not rely on static/global state and remains safe with persistent workers.

## [0.0.11] - 2026-04-15

### Added

- **Route name patterns**: `notified_routes` and `excluded_notified_routes` accept literal names, globs (`*`, `?`), or delimited PCRE (`~…~`, `#…#`, `/…/`). Optional `reset_password_route_pattern` resolves the reset route from the router (first alphabetical match among registered route names; fallback to `reset_password_route_name`). See [CONFIGURATION.md](CONFIGURATION.md#route-name-patterns).
- **`PasswordExpiryServiceInterface::isRouteExcluded()`**: Exposes whether the current route matches any `excluded_notified_routes` entry (used by the expiry listener).

### Changed

- **Documentation**: [README.md](../README.md) and [CONFIGURATION.md](CONFIGURATION.md) describe route patterns, reset route resolution, and duplicate-route validation when using patterns across multiple entities.

## [0.0.10] - 2026-04-15

### Added

- **Repository metadata**: `.github/CODEOWNERS`, pull request template, `.github/SECURITY.md`, and `sync-releases.yml` workflow to align GitHub releases with tags.
- **Makefile**: `validate-translations` target to validate `src/Resources/translations/*.yaml` when running QA locally.
- **Documentation**: Translation override procedure for domain `PasswordPolicyBundle` in [USAGE.md](USAGE.md); table of contents updates for long docs (`CHANGELOG.md`, `DEMO-FRANKENPHP.md`).

### Changed

- **Demos**: `.env.example` uses commented variables per Symfony-style templates; distinct `PORT` / `DEFAULT_URI` per demo; demo `.gitignore` grouped by category (local env, dependencies, archives). MySQL services no longer publish host ports (access via Docker network only).
- **Demo orchestration**: Root `demo/Makefile` runs `update-bundle-all` before `release-check` test and verify steps.
- **README**: Call-to-action uses the exact phrase `Found this useful?`; tests section lists PHP coverage and marks TS/JS and Python as N/A where applicable.
- **`make setup-hooks`**: Installs `pre-commit` by copying `.githooks/pre-commit` to `.git/hooks/pre-commit` with execute permission.

### Fixed

- **Coverage script**: `.scripts/php-coverage-percent.sh` is executable and parses PHPUnit `Lines:` summary reliably (ANSI codes, spacing).
- **Tests**: `PasswordPolicyBundleTest` relocated to `tests/Unit/`; unit test fixes for PHP 8.1+ `readonly` properties in mocks.

## [0.0.9] - 2026-03-16

### Added
- **Logging System**: Full logging for password policy events with configurable levels (`debug`, `info`, `notice`, `warning`, `error`) and optional enable/disable via configuration.
- **Symfony Events for Extensibility**: New events (`PasswordExpiredEvent`, `PasswordHistoryCreatedEvent`, `PasswordChangedEvent`, `PasswordReuseAttemptedEvent`) dispatched from the bundle so applications can plug custom logic.
- **Cache System for Performance**: Optional cache for password expiry checks using Symfony Cache (`cache.app`), with TTL configuration and automatic invalidation when the password changes.
- **Multiple Entities Support Improvements**: Additional validation for duplicate routes, reset password route names, and notified routes when configuring multiple entities.
- **Configuration Documentation Enhancements**: More detailed `Configuration.php` node descriptions surfaced in `docs/CONFIGURATION.md` and IDE auto‑completion.

### Fixed
- **Null-Safety and Edge Cases**: Additional guards around entities configuration, route names and date handling in expiry and policy services/listeners based on the coverage analysis.
- **Password History Cleanup**: `PasswordHistoryService::getHistoryItemsForCleanup()` now reliably returns the items that should be removed.

### Changed
- **PasswordPolicyService::isPasswordValid()**: Refined clone and fallback paths with focused tests and small internal refactors for better testability (no behavior change).

## [0.0.8] - 2025-03-11

### Fixed
- **Tests – TokenInterface::getUser() return type**: All test mocks and stubs now respect Symfony’s `?UserInterface` return type
  - User mocks in `PasswordExpiryServiceTest` and `PasswordExpiryListenerTest` implement both `HasPasswordPolicyInterface` and `UserInterface` (including `getUserIdentifier()`, `getRoles()`, `eraseCredentials()`)
  - Anonymous user classes in listener tests implement `UserInterface` fully
  - `testGetCurrentUserWithAnonUser` uses `null` instead of string `'anon.'` (invalid for typed `getUser()`)
  - `testGetCurrentUserWithNonHasPasswordPolicyInterface` uses a `UserInterface` mock instead of `stdClass`
- **PHPStan – Mock properties**: Mock properties in unit tests now use **intersection** types in `@var` docblocks (`Interface&\Mockery\MockInterface`) instead of union types, so PHPStan recognizes `shouldReceive()` and constructor argument types correctly (0 errors at level 8).

### Changed
- **CI – Release workflow**: Changelog extraction uses escaped version in awk; release body is built via `body_path`; step summary outputs release URL.

## [0.0.6] - 2025-03-10

### Fixed
- **Demo Symfony 8 – Login**: Resolved route conflict so the login form is shown at `/`
  - Removed `demo_home` override from `routes.yaml`; home is now at `/home`, login at `/`
  - Moved `UserFixtures` from `DataFixtures/` to `src/DataFixtures/` so fixtures load and demo users exist
- **Demo – Composer path repo**: Fixed `composer update` when using the bundle from a path repository
  - Added Git `safe.directory` for `/var/password-policy-bundle` in demo Dockerfiles
  - Relaxed bundle constraint in demo `composer.json` to `^0.0.5 || dev-main || dev-master` so path repo resolves
- **Demo Symfony 8 – Cache**: Avoid corrupted container cache when mounting volumes
  - Entrypoint runs `cache:clear` on startup in `APP_ENV=dev` so the container cache stays in sync
- **Demo Symfony 8 – Doctrine**: Set `server_version: '8.0'` in Doctrine config to remove MySQL &lt; 8 deprecation
- **Demo Symfony 8 – intl**: Added PHP `intl` extension in Dockerfile to satisfy Symfony recommendation

### Added
- **README**: Screenshots for the Symfony 8 demo (login, home, users management) in `docs/images/`
- **Demo Makefiles**: New `make cache-clear` target in symfony6, symfony7, and symfony8 demos
- **PHPStan**: Support for Mockery and Symfony interfaces in tests
  - Added `phpstan/phpstan-mockery` and `phpstan/extension-installer`
  - Added `symfony/password-hasher` and `symfony/security-core` to require-dev for analysis
  - Extensions loaded via extension-installer (no duplicate includes in `phpstan.neon.dist`)
- **Tests**: Null-safety and assertion fixes for PHPStan level 8
  - `PasswordHistoryTraitTest` and `PasswordHistoryServiceTest`: null checks for `getCreatedAt()`
  - Replaced `assertTrue(true)` with `addToAssertionCount(1)` where appropriate
  - DocBlock generics for `ArrayCollection` and `Collection` return types in tests

### Changed
- **Demo Symfony 8**: Doctrine DBAL config now sets `server_version: '8.0'` explicitly
- **PasswordExpiryListener**: Now receives `TokenStorageInterface` via constructor (injected by the extension as `security.token_storage`). Token is no longer read from the expiry service; if you instantiate the listener manually, add the new second argument.
- **PHPStan level 8 – 0 errors**: Full static analysis compliance without exclusions
  - **src**: Typed arrays (`array<string, mixed>`, `array<int, string>`, etc.), `getRootNode()` only (removed BC branch), `getContainerExtension()` return type, `PasswordAuthenticatedUserInterface` checks in `PasswordPolicyService`, null-safety for `getCreatedAt()` and Carbon, `PasswordHistoryTrait` return types (`DateTimeInterface`, non-null string), Doctrine `ClassMetadata`/attributes removed from listener (registration via DI only), `array_key_exists`/changeSet handling in entity listener
  - **Tests**: Mock types as `Interface|MockInterface` for phpstan-mockery; `ClassMetadata` in tests via reflection helper; `PasswordExpiryListenerTest` and demos use injected `tokenStorage` mock; `PasswordHistoryMock` typed `user` and `getUser()`; `makePasswordHistoryMock` fixed Mockery chaining; redundant assertions replaced or removed
  - **Configuration**: Duplicate extension includes removed so extension-installer is the single source

## [0.0.5] - 2025-12-17

### Fixed
- **Password Reuse Detection**: Significantly improved password reuse detection mechanism
  - Completely rewrote `PasswordPolicyService::isPasswordValid()` for better reliability
  - Now uses `password_verify()` as the primary method (most reliable for bcrypt/argon2 hashes)
  - Improved fallback to `UserPasswordHasherInterface` for Symfony-specific hashers
  - Better error handling when cloning entities fails
  - Handles non-cloneable entities by temporarily setting password and restoring it
  - Better compatibility with different password hashing algorithms
  - Resolves issues where password reuse was not being detected correctly
- **Request Route Access**: Fixed compatibility with Symfony 6, 7, and 8
  - Changed `$request->get('_route')` to `$request->attributes->get('_route')` in `PasswordExpiryListener`
  - Uses the correct API for accessing request attributes in modern Symfony versions
  - Maintains full compatibility with Symfony 6, 7, and 8
  - Resolves "Attempted to call an undefined method named 'get'" error
- **Demo Projects Structure**: Fixed controller and form locations
  - Moved `UserController` from root to `src/Controller/` in symfony7 and symfony8
  - Moved form classes (`ChangePasswordType`, `UserType`) to `src/Form/` in symfony7 and symfony8
  - Resolves "Unable to generate a URL for the named route" and "class does not exist" errors
- **Form Constraints Syntax**: Updated constraint syntax for Symfony 7 and 8 compatibility
  - Changed `NotBlank` and `Length` constraints to use named arguments instead of arrays
  - Compatible with Symfony 6, 7, and 8 (all require PHP 8.1+)
  - Resolves "Passing an array of options to configure constraint is no longer supported" errors

### Added
- **Password Extension Detection**: New feature to detect when a new password is an extension of an old password
  - Detects common extension patterns: adding numbers (0-999) or special characters (!, @, #, $, %) to the beginning or end
  - Example: If user had "password" and tries "password123", it will be detected and rejected
  - Configurable per entity via `detect_password_extensions` option
  - Configurable minimum length via `extension_min_length` option (default: 4)
  - Can be enabled globally in YAML configuration or per-field using constraint attributes
  - Separate error message for extensions vs exact matches
  - Logs extension detection attempts with match type information
- **Password History Interface Enhancement**: Added `removePasswordHistory()` method to `HasPasswordPolicyInterface`
  - New method allows proper removal of password history entries from collections
  - Required for `PasswordHistoryService` to maintain history limits correctly
  - All demo entities now implement this method
  - Updated README.md with example implementation
- **Password Policy Configuration Service**: New service for managing entity-specific configurations
  - `PasswordPolicyConfigurationService` stores and retrieves configuration per entity
  - Allows validators to access YAML configuration settings
  - Enables per-entity configuration for extension detection
- **Demo Projects Improvements**: Enhanced demo projects consistency
  - Added `UserRepository` to symfony7 and symfony8
  - All demo projects now have consistent structure and dependencies
  - Fixed missing repository classes that caused autowiring errors

### Changed
- **Doctrine Configuration**: Updated Doctrine configuration for Symfony 8 compatibility
  - Removed deprecated `auto_generate_proxy_classes` option (not needed in ORM 3.0)
  - Removed deprecated `enable_lazy_ghost_objects` option (enabled by default in ORM 3.0)
  - Updated `doctrine/orm` to `^3.0` for Symfony 8 demo
  - Updated `doctrine/doctrine-bundle` to `^3.0` for Symfony 8 demo
  - Updated `doctrine/doctrine-migrations-bundle` configuration for Symfony 8 compatibility
- **PasswordPolicy Constraint**: Enhanced with new options
  - Added `detectExtensions` property to enable extension detection per field
  - Added `extensionMinLength` property to configure minimum length for extension detection
  - Added `extensionMessage` property for custom error message when extension is detected
  - Added new error code `PASSWORD_EXTENSION` for extension violations

## [0.0.4] - 2025-12-17

### Fixed
- **PasswordPolicy Attribute Support**: Fixed PHP 8 attribute support for `PasswordPolicy` constraint
  - Removed `@Annotation` and `@Target` PHPDoc annotations that caused Symfony to use `AnnotationLoader` instead of `AttributeLoader`
  - Now properly uses PHP 8 `#[\Attribute]` attribute for Symfony 6, 7, and 8 compatibility
  - Resolves "Attempting to use non-attribute class as attribute" error
- **Demo Route References**: Fixed incorrect route name references in use cases templates
  - Changed `app_login` to `login` in all use case templates
  - Updated all three demo projects (Symfony 6.4, 7.0, and 8.0)
  - Resolves "Unable to generate a URL for the named route" errors

### Changed
- **Demo Template Styling**: Improved styling for "Additional Resources" section in use cases
  - Added button-style links with hover effects
  - Improved visual consistency and user experience
  - Better responsive layout with flexbox

## [0.0.3] - 2025-12-17

### Added
- **Comprehensive Demo Use Cases System**: Complete demonstration of all bundle features
  - New `UseCasesController` in all demo projects (Symfony 6.4, 7.0, and 8.0)
  - Six detailed use case pages demonstrating:
    - Password Expiry Detection - Real-time expiry status, locked routes, and excluded routes
    - Password History Tracking - Complete history view with timestamps
    - Password Reuse Prevention - Visual demonstration of reuse prevention mechanism
    - Password Validation - Explanation of `@PasswordPolicy` validator constraint
    - Excluded Routes - Understanding route exclusion logic
    - Redirect on Expiry - Automatic redirection configuration
  - Refactored template structure with base template and reusable partials
  - Eliminated code duplication across all use case templates
  - Consistent styling and improved maintainability
  - Integration with `PasswordExpiryServiceInterface` for real-time data
  - Accessible from home page with direct links

### Changed
- **Demo Template Refactoring**: Improved template structure to eliminate code duplication
  - Created `use_cases/base.html.twig` base template for all use case pages
  - Created reusable partials: `_not_authenticated.html.twig` and `_user_status.html.twig`
  - Standardized CSS classes (info-box-success, info-box-danger, etc.)
  - Consistent table styling across all pages
  - Better code organization and maintainability
- **Demo Configuration Updates**: Enhanced configuration files in all demos
  - Added `redirect_on_expiry: false` configuration option (documented)
  - Added `enable_logging: true` and `log_level: info` configuration
  - Added commented cache configuration options for future reference
  - Improved configuration documentation with inline comments

### Fixed
- **CHANGELOG.md**: Fixed duplicate `[Unreleased]` sections and language inconsistencies
  - Consolidated all unreleased changes into single section
  - Translated Spanish content to English for consistency
- **CONFIGURATION.md**: Removed duplicate "Caching" section
  - Eliminated redundant caching documentation
  - Improved document structure

## [0.0.2] - 2025-12-16

### Fixed
- **Test Suite Improvements**: Fixed multiple test issues and added missing test cases
  - Added missing Doctrine dependencies (`doctrine/orm`, `doctrine/collections`) to `composer.json` for tests
  - Added Mockery as dev dependency for mocking in tests
  - Fixed `ValidationException` to properly extend `Exception` class
  - Fixed `PasswordHistoryTrait` return types to match interface (`setPassword()` and `setCreatedAt()` now return `self`)
  - Fixed `PasswordPolicyValidator::validate()` to return `void` as required by Symfony's `ConstraintValidatorInterface`
  - Added test for error handling when reset password route generation fails (`testOnKernelRequestWithInvalidRoute`)
  - Added tests for non-cloneable objects and objects without `setPassword()` method in `PasswordPolicyService`
  - Improved test mocks to properly handle `tokenStorage` access in `PasswordExpiryListener` tests
  - Fixed test type hints and return types for better compatibility
  - Fixed `PasswordPolicyExtensionTest` to use mock entity classes instead of non-existent `App\Entity\User`
  - Fixed `testOnFlushUpdates` to properly mock `getIdentityMap()` method
  - Fixed `testOnKernelRequestExcludedRoute` to correctly handle `isPasswordExpired()` call expectations
  - Improved `PasswordPolicyService` tests to use valid bcrypt hashes for `password_verify()` fallback
  - Fixed tests for `getUserIdentifier()` and `getEmail()` methods using concrete classes instead of mocks for `method_exists()` compatibility
  - **All tests now passing**: 77 tests, 129 assertions, 0 errors, 0 failures

### Added
- **Test Coverage Improvements**: Significantly increased test coverage
  - Added comprehensive tests for private methods using reflection (`getCacheKey()`, `getCurrentUser()`, `prepareEntityClass()`)
  - Added tests for logging methods with different log levels in all listeners and validators
  - Added tests for edge cases in `PasswordPolicyService::isPasswordValid()` (exceptions, fallbacks)
  - Added tests for cache functionality in `PasswordExpiryService` (cache hit, cache miss, cache invalidation)
  - Added tests for `PasswordExpiryListener` with different scenarios (array error messages, event dispatcher, getUserIdentifier, getEmail)
  - Added tests for `PasswordEntityListener` logging functionality
  - Added tests for `PasswordPolicyValidator` logging functionality
  - Added tests for `PasswordPolicyExtension` validation (duplicate routes, duplicate notified routes)
  - Current test coverage: **84.46% lines, 60% methods** (473/560 lines covered)

## [0.0.1] - 2025-12-15

### Added
- Initial release of Password Policy Bundle
- Password history tracking
- Password expiry enforcement
- Configurable password policies per entity
- Doctrine lifecycle events integration
- Customizable expiry notifications and routes
- Validator constraint for password policy validation
- Support for Symfony 6.0, 7.0, and 8.0
- Support for PHP 8.1, 8.2, 8.3, 8.4, and 8.5
- **Symfony Flex Recipe**: Created Flex recipe for automatic installation and configuration
  - Bundle registration is now automatic when using Symfony Flex
  - Default configuration file is automatically created at `config/packages/nowo_password_policy.yaml`
  - Recipe includes manifest.json, configuration file with examples, and post-install message
  - Recipe structure ready for publishing to symfony/recipes-contrib or private recipe repository
- **Demo Projects**: Complete demo projects for Symfony 6.4, 7.0, and 8.0
  - Each demo includes MySQL database with isolated containers (ports 33061, 33062, 33063)
  - Doctrine migrations for database schema (`users` and `password_history` tables)
  - DataFixtures with sample users in different password expiry states:
    - User with password expiring soon (85 days old)
    - User with recently changed password
    - User with expired password (100 days old)
  - Full CRUD interface for testing password policy functionality:
    - List users with expiry status indicators (Active, Expiring Soon, Expired)
    - Create new users with password validation
    - Edit users and change passwords (tests password history validation)
    - View user details with complete password history
    - Delete users
  - Visual indicators for password expiry status with color-coded badges
  - Password history tracking demonstration with timestamps
  - Docker Compose setup with PHP-FPM, Nginx, and MySQL
  - Makefile commands for easy demo management (`make database-<demo>`)
  - Two options for loading initial data: DataFixtures (recommended) or MySQL init scripts
  - Complete form validation and error handling
  - Well-structured Twig templates using inheritance and partials
- **Documentation Structure**: Comprehensive documentation in `docs/` directory
  - `BRANCHING.md` - Git branching strategy
  - `CHANGELOG.md` - Version history
  - `CONTRIBUTING.md` - Contribution guidelines
  - `CONFIGURATION.md` - Detailed configuration guide
- **Development Tools**: Complete development environment setup
  - Docker and Docker Compose configuration
  - Makefile with common development commands
  - PHP CS Fixer configuration
  - PHPUnit configuration with coverage
  - GitHub Actions CI/CD workflow
  - Scripts for database setup, testing, and code quality
- **Test Coverage**: Comprehensive test suite with 100% code coverage
  - Unit tests for all services, validators, and listeners
  - Tests for DependencyInjection (Configuration and Extension)
  - Tests for PasswordPolicyBundle
  - CI/CD validation of 100% coverage requirement

### Changed
- **Migration to Nowo.tech**: Complete migration from `hec-franco/password-policy-bundle` to `nowo-tech/password-policy-bundle`
  - Changed namespace from `HecFranco\PasswordPolicyBundle` to `Nowo\PasswordPolicyBundle`
  - Updated configuration alias from `hec_franco_password_policy` to `nowo_password_policy`
  - Updated all references and documentation
  - Updated composer.json with proper vendor, namespace, and metadata
  - Updated service definitions to use new namespace
  - Updated translation files with new configuration alias
  - Updated to follow ESTANDARES_MINIMOS.md standards
- **Modern Symfony Components**: Updated to use modern Symfony security components
  - Replaced deprecated encoder interfaces with `UserPasswordHasherInterface`
  - Updated PHPDoc comments to reflect correct Symfony security interfaces
  - Improved compatibility with Symfony 6.0, 7.0, and 8.0
- **Demo Templates Refactoring**: Improved Twig template structure in demo projects
  - Created base template (`base.html.twig`) with centralized CSS styles
  - Implemented template inheritance using `{% extends %}` and `{% block %}`
  - Created reusable partial templates (`_password_status.html.twig`, `_user_actions.html.twig`)
  - Eliminated code duplication across all templates
  - Improved maintainability and consistency across all demo templates
  - Applied refactoring to all three demo projects (Symfony 6.4, 7.0, and 8.0)

### Features
- **Password History**: Prevents users from reusing old passwords
- **Password Expiry**: Forces password changes after a specified period
- **Flexible Configuration**: Per-entity configuration for different password policies
- **Doctrine Integration**: Automatic password history tracking via Doctrine events
- **Route-based Expiry**: Configurable routes for expiry notifications and exclusions
