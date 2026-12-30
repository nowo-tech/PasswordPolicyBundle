# Feature Specification: PasswordPolicyBundle baseline (100% code coverage)

**Feature Branch**: `001-baseline`  
**Created**: 2026-07-07  
**Last updated**: 2026-09-24  
**Status**: Active  
**Input**: Backfill GitHub Spec Kit baseline documenting 100% of production code in `src/`.

**Related docs**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/USAGE.md`](../../docs/USAGE.md)  
**Code inventory (traceability)**: [`code-inventory.md`](code-inventory.md)

---

## Summary

**Package**: `nowo-tech/password-policy-bundle`  
**Configuration root**: `nowo_password_policy`

Symfony bundle enforcing password history (reuse prevention), optional extension detection, password expiry on configured routes, Doctrine-backed history persistence, and domain events for auditing.

---

## User Scenarios & Testing

### User Story 1 — Reject password reuse (Priority: P1)

As a security officer, I configure password history on user entities so that registration and password-change forms reject passwords that match recent hashes.

**Independent Test**: Apply `PasswordPolicy` constraint to a `HasPasswordPolicyInterface` entity with seeded history; submit a previously used password → violation with `PASSWORD_IN_HISTORY` code.

**Acceptance Scenarios**:

1. **Given** history contains a matching hash, **When** validator runs, **Then** violation uses `{{ days }}` parameter from history `createdAt`.
2. **Given** `detect_password_extensions=true`, **When** new password extends an old one (suffix/prefix heuristics), **Then** violation uses `PASSWORD_EXTENSION` code and optional `extensionMessage`.
3. **Given** entity does not implement `HasPasswordPolicyInterface`, **When** validator runs, **Then** `ValidationException` is thrown.

---

### User Story 2 — Auto-track password history (Priority: P1)

As an integrator, I rely on Doctrine `onFlush` so password changes automatically create history rows and trim entries beyond `passwords_to_remember`.

**Independent Test**: Flush entity with changed password field → `PasswordHistoryCreatedEvent` dispatched, oldest entries removed when limit exceeded.

**Acceptance Scenarios**:

1. **Given** password field change detected in unit of work, **When** `PasswordEntityListener::onFlush` runs, **Then** prior hash is persisted to history collection and `passwordChangedAt` updated.
2. **Given** history count exceeds limit, **When** cleanup runs, **Then** `PasswordHistoryService` removes oldest entries newest-first.
3. **Given** expiry cache enabled, **When** password changes, **Then** `PasswordExpiryService` cache is invalidated for the user.

---

### User Story 3 — Enforce password expiry on routes (Priority: P1)

As an integrator, I define notified routes and optional redirect so expired passwords surface flash messages or redirect to reset password. I can control how often the flash reappears and where throttle state is stored (session vs shared cache for multi-pod / FrankenPHP).

**Independent Test**: Authenticated user with expired password hits a notified route → flash message according to `flash_strategy`; with `redirect_on_expiry=true` → redirect to resolved reset route; with `flash_throttle_storage=cache` → throttle state shared across workers via `cache.app`.

**Acceptance Scenarios**:

1. **Given** route matches `notified_routes` and not `excluded_notified_routes`, **When** password is expired, **Then** `PasswordExpiredEvent` fires and flash is added at most once per HTTP request (request attribute guard).
2. **Given** `flash_strategy=always` (default), **When** user navigates after the flash was consumed, **Then** flash is re-added on the next locked-route request.
3. **Given** `flash_strategy=once_per_session` or `interval`, **When** throttle storage says the flash was already shown within the window, **Then** no new flash is added (logging, event, and redirect still apply).
4. **Given** `flash_strategy=never`, **When** password is expired on a locked route, **Then** no flash is added.
5. **Given** `flash_throttle_storage=cache` and a configured cache pool (`cache.app` or custom service id), **When** extension compiles, **Then** `CacheExpiryFlashThrottleStorage` is wired; **When** pool is missing, **Then** `ConfigurationException` at compile time.
6. **Given** `flash_throttle_storage_service` set, **When** extension loads, **Then** custom `ExpiryFlashThrottleStorageInterface` is used instead of built-in session/cache backends.
7. **Given** `reset_password_route_pattern` set, **When** resolving reset URL, **Then** `RouteNameMatcher` picks first alphabetical matching route or falls back to `reset_password_route_name`.
8. **Given** `redirect_on_expiry=true`, **When** expiry detected on main request, **Then** `RedirectResponse` to generated reset URL.

---

### User Story 4 — Configure per-entity policies (Priority: P2)

As an integrator, I map multiple entity classes under `entities` with distinct field names, history limits, expiry days, and extension settings.

**Acceptance Scenarios**:

1. **Given** valid entity FQCN in config, **When** extension loads, **Then** dedicated `PasswordEntityListener` and `PasswordExpiryConfiguration` are registered per entity.
2. **Given** duplicate reset routes across entities, **When** extension loads, **Then** `ConfigurationException` prevents ambiguous routing.
3. **Given** `enable_cache=true`, **When** expiry checked repeatedly, **Then** result cached with configurable TTL until password change.

---

### Edge Cases

- Null/empty password in validator: skipped (no violation).
- Password verification tries `password_verify()` first, then Symfony hasher via cloned user or temporary `setPassword` fallback — never plain hash comparison.
- Sub-requests: expiry listener processes only main requests.
- FrankenPHP / duplicate kernel events: request attribute prevents duplicate flash messages within the same request lifecycle.
- FrankenPHP worker mode (`reset_kernel` false / no `services_resetter`): `PasswordEntityListener` clears its duplicate-history guard at the start of every flush and implements `ResetInterface`; `PasswordPolicyValidator` must not call `Carbon::setLocale()`; `PasswordExpiryListener` must ignore main requests without `_firewall_context` so a stale token cannot leak across requests. Full audit: [`docs/FRANKENPHP-WORKER-AUDIT.md`](../../docs/FRANKENPHP-WORKER-AUDIT.md).
- FrankenPHP worker mode / Kubernetes multi-pod: `flash_throttle_storage=session` is unreliable unless sessions are shared; `cache` (Redis/Memcached via `cache.app`) is recommended for `once_per_session` and `interval`.
- Flash bag peek: identical message already in flash bag is not duplicated before render.
- Missing cache service when `flash_throttle_storage=cache`: compile-time `ConfigurationException` with integrator guidance.
- Missing entity class at compile time: configuration exception during container build.

---

## Requirements

### Bundle & DI

- **FR-BUNDLE-001**: `PasswordPolicyBundle` MUST expose `PasswordPolicyExtension` as container extension.
- **FR-DI-001**: `services.yml` MUST autowire services under `Service\`, wire `PasswordPolicyValidator`, and register `PasswordExpiryListener` manually (autowire disabled) with explicit arguments from extension.
- **FR-CFG-001**: `Configuration` MUST define `nowo_password_policy` tree: required `entities` map, `expiry_listener` (including `flash_strategy`, `flash_interval_minutes`, `flash_throttle_storage`, `flash_throttle_cache_service`, `flash_throttle_cache_ttl`, `flash_throttle_storage_service`), `log_level`, `enable_logging`, `enable_cache`, `cache_ttl`.
- **FR-CFG-002**: `PasswordPolicyExtension` MUST load services, register per-entity listeners, configure validator logging/events, inject cache into `PasswordExpiryService`, register expiry flash throttle storage, wire `PasswordExpiryListener` with explicit arguments, and validate entity classes exist.
- **FR-CFG-003**: `PasswordPolicyConfigurationService` MUST resolve per-entity settings (extension detection, field names) for validator and listeners.

### Domain model

- **FR-MODEL-001**: `HasPasswordPolicyInterface` MUST define password, history collection, change timestamp, and identity accessors consumed by services and listeners.
- **FR-MODEL-002**: `PasswordHistoryInterface` MUST expose hashed password and `createdAt` for reuse messaging.
- **FR-MODEL-003**: `PasswordExpiryConfiguration` MUST carry per-entity expiry days, notified/excluded routes, and reset route resolution settings.
- **FR-MODEL-004**: `ExpiryFlashStrategy` MUST define allowed `flash_strategy` values: `always`, `once_per_session`, `interval`, `never`.
- **FR-MODEL-005**: `ExpiryFlashThrottleStorageType` MUST define built-in throttle backends: `session`, `cache`.
- **FR-MODEL-006**: `CurrentPasswordHistory` MUST represent the entity's current password as a transient (never persisted) history entry so reuse of the active password gets the same violation, logging and `PasswordReuseAttemptedEvent` as older history entries.
- **FR-TRAIT-001**: `PasswordHistoryTrait` MUST provide default history collection helpers for Doctrine entities.

### Expiry flash throttling

- **FR-FLASH-001**: `ExpiryFlashThrottleStorageInterface` MUST expose `getLastShownAt(subjectKey)` and `markShown(subjectKey, timestamp)` for per-user (or session fallback) throttle state.
- **FR-FLASH-002**: `SessionExpiryFlashThrottleStorage` MUST persist throttle timestamps in the HTTP session (namespaced by subject key).
- **FR-FLASH-003**: `CacheExpiryFlashThrottleStorage` MUST persist throttle timestamps in a PSR-6 pool with configurable TTL (shared Redis/Memcached for multi-pod).

### Password history

- **FR-HIST-001**: `PasswordHistoryService` MUST sort history by `createdAt` descending and remove entries beyond configured limit via entity `removePasswordHistory()`.
- **FR-LIST-001**: `PasswordEntityListener` on `onFlush` MUST detect password field changes, create history entries, dispatch `PasswordChangedEvent` / `PasswordHistoryCreatedEvent`, deduplicate via a per-flush processed map keyed by entity identity + old hash (store only a flag, never the history entity), clear that map at the start of every flush, and implement `ResetInterface` (`kernel.reset`) for worker safety.
- **FR-LIST-001a**: Under FrankenPHP worker mode without kernel reset, a retried password change or a second entity with the same stored hash MUST still create history (no cross-request / cross-user skip).
- **FR-LIST-003**: With `password_change_lock` (default `true`), the history listener MUST lock the subject's row inside the host's flush (`preUpdate`) and fail the flush with `PasswordChangeConflictException` (a transaction-doctrine `LockConflictExceptionInterface`) when the stored password differs from the one the request loaded, so the later of two concurrent password changes writes nothing (REQ-RUNTIME-003; see `docs/CONCURRENCY.md`).

### Password reuse policy

- **FR-POL-001**: `PasswordPolicyService` MUST locate history by plain password (`getHistoryByPassword`) and by extension heuristics (`getHistoryByPasswordExtension`) using secure verification only.
- **FR-VAL-001**: `PasswordPolicy` constraint MUST expose `message`, `extensionMessage`, `detectExtensions`, `extensionMinLength` options.
- **FR-VAL-002**: `PasswordPolicyValidator` MUST dispatch `PasswordReuseAttemptedEvent`, log attempts when enabled, and build violations with translation parameters. Locale for `{{ days }}` MUST be applied on a local Carbon instance; MUST NOT call `Carbon::setLocale()` (process-wide).
- **FR-VAL-003**: Policy services MAY implement `CurrentPasswordMatcherInterface` to tell whether a plain password matches the current (still active) hash; the validator then rejects reusing the current password before it enters the history.

### Password expiry

- **FR-EXP-001**: `PasswordExpiryService` MUST determine expiry from `passwordChangedAt` + `expiry_days`, optionally cache per user, invalidate on password change, and resolve reset route names.
- **FR-LIST-002**: `PasswordExpiryListener` on `kernel.request` MUST match routes via `RouteNameMatcher`, add configurable flash messages according to `flash_strategy` and throttle storage, optionally redirect, and dispatch `PasswordExpiredEvent`. Subject key MUST prefer authenticated user id/identifier; fallback to session id when user is unavailable.
- **FR-LIST-002a**: `PasswordExpiryListener` MUST return early on main requests that lack `_firewall_context` (no SecurityBundle firewall matched), so a token left in `TokenStorage` from a previous worker request cannot drive flashes, redirects, events, or logs.
- **FR-ROUTE-001**: `RouteNameMatcher` MUST support literal names, globs (`*`, `?`), and delimited PCRE patterns.

### Events & errors

- **FR-EVT-001**: `PasswordChangedEvent` carries entity after password change.
- **FR-EVT-002**: `PasswordExpiredEvent` carries entity when expiry enforced.
- **FR-EVT-003**: `PasswordHistoryCreatedEvent` carries new history entry.
- **FR-EVT-004**: `PasswordReuseAttemptedEvent` carries entity and matching history.
- **FR-ERR-001**: `ConfigurationException` for invalid bundle config (missing entity class, duplicate routes).
- **FR-ERR-002**: `RuntimeException` for listener/runtime failures.
- **FR-ERR-003**: `ValidationException` when constraint applied to wrong entity type.

### Internationalization

- **FR-I18N-001**: Translation files under `Resources/translations/NowoPasswordPolicyBundle.*.yaml` MUST provide keys for validator messages and expiry flash title/message in all shipped locales.

- **HasPasswordPolicyInterface**: Application user (or account) entity contract.
- **PasswordHistoryInterface**: Stored prior password hash with timestamp.
- **PasswordExpiryConfiguration**: Runtime DTO assembled from YAML per entity class.
- **ExpiryFlashThrottleStorageInterface**: Pluggable store for “last expiry flash shown” timestamps (session or shared cache).

---

### Requirements added by the inventory sweep (2026-11-16)

Areas introduced by releases after the baseline review; each requirement names the area and what its main source does (class docblock).

- **FR-HISTORY-001** `src/History/`: Default PasswordHistoryRepositoryInterface adapter: the history association of a HasPasswordPolicyInterface Doctrine entity (the rows the onFlush listener writes).
- **FR-PERSONALDATA-001** `src/PersonalData/`: Default PasswordPolicyPersonalDataSubjectResolverInterface: the subject the bundle's PasswordPolicySubjectResolverInterface finds for the user object (a HasPasswordPolicyInterface entity, a PasswordPolicySubjectInterface or a PasswordPolicySubjectAwareInter.
- **FR-SUBJECT-001** `src/Subject/`: SPI (since 1.12.0): the read-only subject of the current request, for the expiry check when the security user is not a `HasPasswordPolicyInterface` entity (a DDD host's security adapter).
- **FR-WORKER-001** `src/Worker/`: Tracks which unit of work runs in this process, so a boundary listener acts only at the OUTERMOST request, Messenger message or console command (REQ-RUNTIME-002; audits NM and NL2-v, same design as PageBuilderKitBundle `UnitOfWorkBoundaries`).

## Success Criteria

- **SC-001**: **117/117** production files under `src/` mapped (audited 2026-12-30) in [`code-inventory.md`](code-inventory.md).
- **SC-002**: Configuration keys in `docs/CONFIGURATION.md` match `Configuration.php`.
- **SC-003**: PHPUnit + PHPStan pass (`composer qa`).
- **SC-004**: Reuse and expiry flows covered by tests under `tests/`.
- **SC-005**: No password hash compared via plain string equality in policy service.

---

## Configuration reference (normative defaults)

| Key | Default | Behavior |
| --- | --- | --- |
| `entities.*.password_field` | `password` | Monitored hash field |
| `entities.*.password_history_field` | `passwordHistory` | History collection |
| `entities.*.passwords_to_remember` | `3` | Max history entries |
| `entities.*.expiry_days` | `90` | Days until expiry |
| `entities.*.reset_password_route_name` | *(required)* | Fallback reset route |
| `entities.*.detect_password_extensions` | `false` | Extension heuristic |
| `entities.*.extension_min_length` | `4` | Min base length for extensions |
| `expiry_listener.redirect_on_expiry` | `false` | Flash-only vs redirect |
| `expiry_listener.flash_strategy` | `always` | `always`, `once_per_session`, `interval`, `never` |
| `expiry_listener.flash_interval_minutes` | `30` | Minutes between flashes when strategy is `interval` |
| `expiry_listener.flash_throttle_storage` | `session` | `session` or `cache` (shared pool for multi-pod) |
| `expiry_listener.flash_throttle_cache_service` | `cache.app` | Symfony cache pool service id when storage is `cache` |
| `expiry_listener.flash_throttle_cache_ttl` | `86400` | Cache entry TTL seconds for throttle state |
| `expiry_listener.flash_throttle_storage_service` | `null` | Optional custom `ExpiryFlashThrottleStorageInterface` service id |
| `expiry_listener.priority` | `0` | Kernel listener priority |
| `enable_logging` | `true` | PSR-3 logging of policy events |
| `enable_cache` | `false` | Expiry check caching |
| `cache_ttl` | `3600` | Cache TTL seconds |

---

## Explicit non-goals

- Password complexity rules (use PasswordStrengthBundle).
- Account lockout or rate limiting.
- Storing or hashing passwords (application responsibility).
- Demo-only behavior unless documented as stable API.

---

## Validation

| Check | Command |
| --- | --- |
| Full QA | `composer qa` or `make release-check` |
| PHP tests | `vendor/bin/phpunit` |
| Static analysis | `vendor/bin/phpstan analyse` |
| Code inventory | Row count matches `find src -type f \| wc -l` |

When changing behavior, update this spec, `code-inventory.md`, tests, and integrator docs.
