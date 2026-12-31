# Configuration Guide

This document describes how to configure the Password Policy Bundle.

## Table of contents

- [Configuration File](#configuration-file)
- [Configuration Options](#configuration-options)
  - [Entity Configuration](#entity-configuration)
  - [Expiry Listener Configuration](#expiry-listener-configuration)
  - [Logging Configuration](#logging-configuration)
  - [Cache Configuration](#cache-configuration)
  - [Personal data (GDPR) configuration](#personal-data-gdpr-configuration)
- [How It Works](#how-it-works)
  - [Password History](#password-history)
  - [Password Expiry](#password-expiry)
    - [Route name patterns](#route-name-patterns)
    - [Route configuration recommendations](#route-configuration-recommendations)
    - [Flash notification strategies](#flash-notification-strategies)
    - [Expiry flash and throttle storage — complete examples](#expiry-flash-and-throttle-storage--complete-examples)
  - [Caching](#caching)
- [Examples](#examples)
  - [Basic Configuration](#basic-configuration)
  - [Advanced Configuration](#advanced-configuration)
- [Multiple Entities Configuration](#multiple-entities-configuration)
  - [Important Considerations](#important-considerations)
  - [Example: Multiple Entities](#example-multiple-entities)
  - [Validation](#validation)
- [Events](#events)
- [Best Practices](#best-practices)
- [Demo Projects](#demo-projects)
- [Configuration examples reference](#configuration-examples-reference)
- [Runtime settings (REQ-RUNTIME-004)](#runtime-settings-req-runtime-004)

## Configuration File

The bundle configuration is defined in `config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            password_field: password
            password_history_field: passwordHistory
            passwords_to_remember: 5
            expiry_days: 60
            reset_password_route_name: user_reset_password
            notified_routes: 
                - user_profile
                - user_settings
            excluded_notified_routes: 
                - user_logout
    expiry_listener:
        priority: 0
        redirect_on_expiry: false
        flash_strategy: once_per_session
        flash_interval_minutes: 30
        error_msg:
            text:
                title: 'Your password expired.'
                message: 'You need to change it'
            type: 'error'
    enable_logging: true
    log_level: info
```

## Configuration Options

### Entity Configuration

Each entity that implements `HasPasswordPolicyInterface` must be configured under `entities`:

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `password_field` | `string` | `'password'` | The name of the password field in the entity. This field will be monitored for changes to track password history. |
| `password_history_field` | `string` | `'passwordHistory'` | The name of the password history collection field in the entity. This should be a OneToMany or ManyToMany relationship to a PasswordHistoryInterface entity. |
| `passwords_to_remember` | `int` | `3` | The maximum number of previous passwords to keep in history. When this limit is exceeded, the oldest passwords are automatically removed. 0 or more. As an environment variable (`%env(int:NAME)%`), empty means the default and anything that is not a whole number is an error. A number below 0 is deprecated. |
| `expiry_days` | `int` | `90` | Number of days after which a password expires. After this period, users will be notified or redirected to change their password. |
| `reset_password_route_name` | `string` | **required** | Fallback route name used when generating the reset URL (required for backward compatibility). When `reset_password_route_pattern` is set and resolves a name from the router, that name is used instead. |
| `reset_password_route_pattern` | `string` \| `null` | `null` | Optional pattern to select the reset route name from the application router: **first match in alphabetical order** among registered route names. Same syntax as entries in `notified_routes` (see [Route name patterns](#route-name-patterns)). If unset or no match, `reset_password_route_name` is used. |
| `notified_routes` | `array` | `[]` | Entries where expiry is enforced (literals or patterns; see [Route name patterns](#route-name-patterns)). The listener compares the current request route name (`_route`) against each entry. |
| `excluded_notified_routes` | `array` | `[]` | Entries where expiry handling is skipped if the current route matches any of them (literals or patterns). Use for login, logout, API auth, or routes that would cause redirect loops. |
| `detect_password_extensions` | `bool` | `false` | If `true`, the `PasswordPolicy` validator also rejects a new password that is an old one plus a single special/digit character or a numeric (0–999) prefix/suffix (e.g. `password123` when `password` is in history). See [Password History](#password-history) for the cost. The constraint option `detectExtensions` overrides it per field. |
| `extension_min_length` | `int` | `4` | Minimum length of the base password considered by extension detection: the new password must be longer than this value and each stripped candidate must be at least this long, otherwise no extension check is made (avoids matching trivial bases such as `abc`). Only used when `detect_password_extensions` is `true`; the constraint option `extensionMinLength` overrides it per field. |
| `history_listener` | `bool` | `true` | Record the history in the Doctrine `onFlush` listener (default). Set `false` to record it yourself through `PasswordHistoryRecorderInterface`; the class then does not have to implement `HasPasswordPolicyInterface` (e.g. a domain class used as the subject of `#[PasswordPolicy]` on a command). Consequences: no history row unless you call `record()` on every change (otherwise the reuse check only sees the current password); `passwordChangedAt` is not stamped on change **nor on insert** (with `expire_when_never_changed: true` an unstamped new user is expired at once, with `false` it never expires); the listener dispatches no event (`PasswordChangedEvent`, `PasswordHistoryCreatedEvent`, `PasswordChangeRecordedEvent`) and does not invalidate the expiry cache for that class. See [USAGE — DDD / hexagonal](USAGE.md#using-it-from-a-ddd--hexagonal-application). |
| `password_change_lock` | `bool` | `true` | REQ-RUNTIME-003. With the history listener, lock the subject's row inside the flush (`preUpdate`) and fail it with `PasswordChangeConflictException` (a lock conflict: 409 + `CONFLICT_001` with transaction-doctrine's bundle) when another request changed the stored password after this one loaded it. `false`: no lock, as before 1.14.0 (the later of two concurrent changes overwrites the first, whose password never reaches the history). See [CONCURRENCY.md](CONCURRENCY.md). |

### Expiry Listener Configuration

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `priority` | `int` | `0` | Priority of the expiry listener. Higher values mean the listener runs earlier. Default is 0. |
| `lock_route` | `string` | - | (Deprecated) Route to redirect when password is expired. Use `redirect_on_expiry` and `reset_password_route_name` instead. |
| `redirect_on_expiry` | `bool` | `false` | If `true`, automatically redirects users to the `reset_password_route_name` when their password expires. If `false`, only shows a flash message without redirecting. |
| `flash_strategy` | `string` | `'always'` | How often the expiry flash is added. See [Flash notification strategies](#flash-notification-strategies). |
| `flash_interval_minutes` | `int` | `30` | Minutes between flashes when `flash_strategy` is `interval`. Minimum is `1`. |
| `flash_throttle_storage` | `string` | `'session'` | Backend for throttle state: `session` or `cache`. Use `cache` with Redis/Memcached for FrankenPHP workers or Kubernetes multi-pod. |
| `flash_throttle_cache_service` | `string` | `'cache.app'` | Symfony cache pool service id when `flash_throttle_storage` is `cache`. |
| `flash_throttle_cache_ttl` | `int` | `86400` | TTL (seconds) for cache entries. For `once_per_session`, align with session lifetime. |
| `flash_throttle_storage_service` | `string` \| `null` | `null` | Custom service implementing `ExpiryFlashThrottleStorageInterface`. Overrides built-in session/cache backends. |
| `error_msg.text.title` | `string` | - | Error message title. Can be a string or translation key. Supports translation keys. |
| `error_msg.text.message` | `string` | - | Error message body. Can be a string or translation key. Supports translation keys. |
| `error_msg.type` | `string` | `'error'` | Flash message type. Common values: "error", "warning", "info", "success". This determines the CSS class and styling of the flash message. |

### Logging Configuration

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `enable_logging` | `bool` | `true` | Enable or disable logging for password policy events. When enabled, important events like password expiry, password changes, and reuse attempts will be logged using Symfony Logger. |
| `log_level` | `string` | `'info'` | Logging level for password policy events. Valid values: "debug", "info", "notice", "warning", "error". All password policy events (expiry detection, password changes, reuse attempts) will be logged at this level. |

### Cache Configuration

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `expire_when_never_changed` | `bool` | `false` | Treat a null `passwordChangedAt` as an expired password (fail closed). New entities get `passwordChangedAt` on creation since 1.9.0; back-fill existing rows before enabling it. Default becomes `true` in 2.0. |
| `enable_cache` | `bool` | `false` | Enable caching for password expiry checks. When enabled, expiry status is cached per user to improve performance. Cache is automatically invalidated when password changes. Requires Symfony Cache component. |
| `cache_ttl` | `int` | `3600` | Cache time-to-live in seconds. Default is 3600 (1 hour). Only used when `enable_cache` is `true`. The cache key includes user ID, class, and password change timestamp, so it's automatically invalidated when password changes. |

### Personal data (GDPR) configuration

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `personal_data.enabled` | `bool` | `true` | With nowo-tech/user-kit-bundle installed, register the UserKit `password_history` eraser (priority 100) and export provider (priority 60). Set `false` when your application already erases and exports the password history. The erasure / export ports are always available. |
| `personal_data.subject_resolver` | `string\|null` | `null` | Service id implementing `PasswordPolicyPersonalDataSubjectResolverInterface`: the password policy subjects of a UserKit user. Default: the bundle subject resolver. |

```yaml
nowo_password_policy:
    personal_data:
        enabled: true
        subject_resolver: null
```

See [USAGE.md — GDPR erasure and export](USAGE.md#gdpr-erasure-and-export).

## How It Works

### Password History

The bundle uses Doctrine lifecycle events (`onFlush`) to:
1. Track password changes
2. Store old passwords in history
3. Update `passwordChangedAt` timestamp
4. Limit history to configured number of passwords

**Validation cost**: On password change, the `PasswordPolicy` validator compares the new plain password against each stored hash (`password_verify` / Symfony hasher). Keep `passwords_to_remember` low (default `3`).

**Current password**: the password in use only enters the history on the *next* change, so the validator also compares the new plain password with the entity's current hash (`getPassword()`) and reports it with the same message and code (`PASSWORD_IN_HISTORY`) as a history match. This relies on the usual flow — validate the form, *then* hash and set the new password. If your application hashes and sets the new password on the entity before validating it, disable the check per constraint with `#[PasswordPolicy(checkCurrentPassword: false)]` (otherwise every change would be rejected).

**Extension detection** (`detect_password_extensions: true`): the service strips allowed single-character and numeric (0–999) prefixes/suffixes, deduplicates candidate base passwords, then verifies each candidate against history. Work is bounded by password length and history size—not by scanning 0–999 on every hash. Leave extension detection disabled unless required; each verification still invokes the password hasher.

### Password Expiry

The expiry listener checks on each request:
1. Calculates days since last password change
2. Compares with configured `expiry_days`
3. Shows flash message with configured text (according to `flash_strategy`)
4. If `redirect_on_expiry` is `true`, redirects to the resolved reset route (see `reset_password_route_pattern` and `reset_password_route_name`)

**Note**: By default (`flash_strategy: always`), the flash is re-added on every locked-route request after the previous message was consumed by the layout. To show it only once per session or on a timer, change `flash_strategy`. To enable automatic redirection, set `redirect_on_expiry: true` in the configuration.

#### Flash notification strategies

| Value | Behaviour |
|-------|-----------|
| `always` | Adds the flash whenever the user hits a locked route and the message is not already in the flash bag (default; same as before v1.2.0). |
| `once_per_session` | Adds the flash at most once per session (recommended for most apps). Resets on logout or session expiry. |
| `interval` | Re-adds the flash only after `flash_interval_minutes` have passed since the last time it was shown in this session. |
| `never` | Never adds a flash. Logging, `PasswordExpiredEvent`, and optional redirect still run. |

Example — show the message once per login session:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: session
```

Example — remind every 15 minutes while the password remains expired:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: interval
        flash_interval_minutes: 15
        flash_throttle_storage: session
```

#### Expiry flash and throttle storage — complete examples

All copy-paste examples also live in [`docs/examples/expiry-flash-and-cache.yaml`](examples/expiry-flash-and-cache.yaml).

##### Flash strategies (`flash_strategy`)

**`always`** — default; flash on every locked route after the previous one was consumed:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: always
```

**`once_per_session`** — at most one flash per user/session window:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: session
```

**`interval`** — flash again only after `flash_interval_minutes`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: interval
        flash_interval_minutes: 30
        flash_throttle_storage: session
```

**`never`** — no flash; use with redirect or custom UX via `PasswordExpiredEvent`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: never
        redirect_on_expiry: true
```

##### Throttle storage: `session` (default)

Single node, local dev, or when Symfony sessions are already stored in Redis/Memcached via `framework.session.handler_id`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: session
```

##### Throttle storage: `cache` + Redis (`cache.app`)

Recommended for **FrankenPHP workers** and **Kubernetes multi-pod**.

`config/packages/cache.yaml`:

```yaml
framework:
    cache:
        app: cache.adapter.redis
        default_redis_provider: '%env(REDIS_URL)%'
```

`config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
        flash_throttle_cache_ttl: 86400
```

Environment (`.env`):

```dotenv
REDIS_URL=redis://redis:6379
```

##### Throttle storage: `cache` + Memcached (`cache.app`)

`config/packages/cache.yaml`:

```yaml
framework:
    cache:
        app: cache.adapter.memcached
        default_memcached_provider: '%env(MEMCACHED_URL)%'
```

`config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
        flash_throttle_cache_ttl: 86400
```

Environment (`.env`):

```dotenv
MEMCACHED_URL=memcached://memcached:11211
```

##### Dedicated cache pool (Redis) — isolate flash throttle keys

`config/packages/cache.yaml`:

```yaml
framework:
    cache:
        pools:
            password_policy.flash_throttle:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_URL)%'
```

`config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: interval
        flash_interval_minutes: 15
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.password_policy.flash_throttle
        flash_throttle_cache_ttl: 86400
```

##### Dedicated cache pool (Memcached)

`config/packages/cache.yaml`:

```yaml
framework:
    cache:
        pools:
            password_policy.flash_throttle:
                adapter: cache.adapter.memcached
                provider: '%env(MEMCACHED_URL)%'
```

`config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: interval
        flash_interval_minutes: 15
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.password_policy.flash_throttle
        flash_throttle_cache_ttl: 86400
```

##### Custom throttle storage service

Implement `Nowo\PasswordPolicyBundle\Service\ExpiryFlash\ExpiryFlashThrottleStorageInterface`:

`config/services.yaml`:

```yaml
services:
    App\Security\ExpiryFlashThrottleStorage:
        autowire: true
```

`config/packages/nowo_password_policy.yaml`:

```yaml
nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage_service: App\Security\ExpiryFlashThrottleStorage
```

When `flash_throttle_storage_service` is set, `flash_throttle_storage` and `flash_throttle_cache_*` are ignored.

##### Expiry check cache (`enable_cache`) — Redis / Memcached

Separate from flash throttle: caches `isPasswordExpired()` per user via `cache.app` (wired automatically by the extension).

Redis:

```yaml
# config/packages/cache.yaml
framework:
    cache:
        app: cache.adapter.redis
        default_redis_provider: '%env(REDIS_URL)%'

# config/packages/nowo_password_policy.yaml
nowo_password_policy:
    enable_cache: true
    cache_ttl: 3600
```

Memcached:

```yaml
framework:
    cache:
        app: cache.adapter.memcached
        default_memcached_provider: '%env(MEMCACHED_URL)%'

nowo_password_policy:
    enable_cache: true
    cache_ttl: 3600
```

##### Adapters not suitable for multi-pod (reference only)

**Filesystem** — single pod / dev only:

```yaml
framework:
    cache:
        app: cache.adapter.filesystem

nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
```

**APCu** — single server, in-process memory only:

```yaml
framework:
    cache:
        app: cache.adapter.apcu

nowo_password_policy:
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
```

##### Production stack (FrankenPHP / Kubernetes) — combined example

```yaml
# config/packages/cache.yaml
framework:
    cache:
        app: cache.adapter.redis
        default_redis_provider: '%env(REDIS_URL)%'

# config/packages/nowo_password_policy.yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            expiry_days: 90
            reset_password_route_name: user_reset_password
            notified_routes:
                - app_dashboard
            excluded_notified_routes:
                - login
                - logout
                - user_reset_password
    expiry_listener:
        flash_strategy: once_per_session
        flash_throttle_storage: cache
        flash_throttle_cache_service: cache.app
        flash_throttle_cache_ttl: 86400
        redirect_on_expiry: false
    enable_cache: true
    cache_ttl: 3600
```

#### FrankenPHP, Kubernetes, and shared storage

The listener deduplicates flashes **within a single request** using request attributes (safe with FrankenPHP workers). For `once_per_session` and `interval`, throttle state must be **shared across workers/pods** when more than one PHP process serves traffic.

| Deployment | Recommended `flash_throttle_storage` | Recommended cache adapter |
|------------|--------------------------------------|---------------------------|
| Single pod / dev | `session` | — |
| FrankenPHP worker mode | `cache` | Redis or Memcached |
| Kubernetes (multiple pods) | `cache` | Redis or Memcached |
| Sessions already in Redis | `session` or `cache` | Either works if shared |

If `flash_throttle_storage: cache` is set but `flash_throttle_cache_service` (default `cache.app`) is missing, the container fails at compile time with a clear configuration error.

**Worker mode without kernel reset (`reset_kernel` false):** the bundle is safe for scenario B (no `services_resetter`). Keep `expiry_listener.priority` at **8 or lower** (default `0`) so SecurityBundle sets `_firewall_context` before the expiry listener runs. Put every `notified_routes` match behind a real firewall (not `security: false`). Full findings and remediations: [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).

#### Route name patterns

Each entry in `notified_routes`, `excluded_notified_routes`, and optional `reset_password_route_pattern` can be:

1. **Literal** — exact match on the Symfony route name (same as before).
2. **Glob** — if the entry contains `*` or `?`, matching uses PHP `fnmatch()` against the route name (e.g. `admin_*`, `app_*_show`).
3. **PCRE** — if the entry starts and ends with the same delimiter (`~`, `#`, or `/`), it is passed to `preg_match()` against the route name (e.g. `~^app_operator\.~` for routes like `app_operator.dashboard`).

**Evaluation order in the listener**: the request must match a **notified** entry (`isLockedRoute`) before expiry logic runs. If the route is also **excluded**, expiry actions (flash, redirect) are not applied. **Exhaustive** listing of routes is no longer required when a prefix or naming convention applies.

**Reset route resolution** (`reset_password_route_pattern`): when set, the bundle loads all route names from `RouterInterface`, sorts them alphabetically, and picks the **first** name that matches the pattern. If none match, or the router is unavailable, the URL is generated with `reset_password_route_name`.

#### Route configuration recommendations

The expiry listener evaluates `notified_routes` on **every main HTTP request** that has a named route (`_route`). Keep the configuration tight so matching stays fast and behaviour stays predictable.

1. **Prefer literal route names** — use exact Symfony route names (e.g. `admin_dashboard`, `user_profile`) whenever you know the target routes. Literals are the cheapest match (string equality).

2. **Use globs and regex only for real prefixes** — reserve `fnmatch` globs (e.g. `admin_*`) or delimited PCRE (e.g. `~^app_admin\.~`) for groups of routes that genuinely share a naming convention. Avoid broad patterns such as `*` or `~.*~` that match almost every route; they force pattern matching on every request and make exclusions harder to reason about.

3. **Keep `notified_routes` minimal** — list only routes where an expired password should trigger expiry handling (flash and optional redirect). Do not add routes “just in case”; empty `notified_routes` means expiry is never enforced on HTTP requests for that entity.

4. **Use `excluded_notified_routes` for auth and escape hatches** — even when a route matches `notified_routes`, exclusions skip expiry actions. Always exclude routes such as **login**, **logout**, **password reset**, and **stateless API** endpoints so users can authenticate, sign out, recover access, or call APIs without redirect loops or blocked flows.

Example (literals + targeted exclusions):

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            expiry_days: 90
            reset_password_route_name: user_reset_password
            notified_routes:
                - user_dashboard
                - user_settings
                - user_profile
            excluded_notified_routes:
                - login
                - logout
                - user_reset_password
                - api_login
                - api_logout
```

When many admin routes share a prefix, a single glob in `notified_routes` plus explicit exclusions is acceptable:

```yaml
            notified_routes:
                - admin_*          # only when admin routes truly share this prefix
            excluded_notified_routes:
                - admin_login
                - admin_logout
                - admin_reset_password
```

See also [Best Practices](#best-practices) for cache and logging recommendations.

**Important**: The bundle uses Doctrine `onFlush` event. Any entity changes after password history recalculation will not be persisted.

### Caching

When `enable_cache` is `true`, the bundle caches password expiry status per user to improve performance:

- **Cache Key**: Includes user ID, entity class, and password change timestamp
- **Automatic Invalidation**: Cache is automatically invalidated when a password changes
- **TTL**: Configurable via `cache_ttl` (default: 3600 seconds / 1 hour)
- **Requirements**: Requires Symfony Cache component (`cache.app` service)

**Benefits**:
- Reduces database queries on each request
- Improves response time for applications with many concurrent users
- Cache automatically stays in sync with password changes

**When to Enable**:
- Applications with high traffic
- Multiple password expiry checks per request
- When performance is a concern

**When to Disable**:
- Development environments
- When real-time expiry status is critical
- If cache service is not available

## Examples

### Basic Configuration

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            reset_password_route_name: user_reset_password
    expiry_listener:
        redirect_on_expiry: false
    enable_logging: true
    log_level: info
```

### Advanced Configuration

```yaml
nowo_password_policy:
    entities:
        App\Entity\User:
            password_field: password
            password_history_field: passwordHistory
            passwords_to_remember: 10
            expiry_days: 30
            reset_password_route_name: user_reset_password
            notified_routes: 
                - user_dashboard
                - user_profile
            excluded_notified_routes: 
                - user_logout
                - api_login
        App\Entity\Admin:
            passwords_to_remember: 20
            expiry_days: 15
            reset_password_route_name: admin_reset_password
            notified_routes: 
                - admin_dashboard
    expiry_listener:
        priority: 10
        redirect_on_expiry: true
        error_msg:
            text:
                title: 'Password Expired'
                message: 'Your password has expired. Please change it to continue.'
            type: 'warning'
    enable_logging: true
    log_level: info
    enable_cache: true
    cache_ttl: 3600
```

## Multiple Entities Configuration

The bundle supports configuring multiple entities with different password policies. This is useful when you have different user types (e.g., regular users and administrators) that require different password policies.

### Important Considerations

1. **Unique Routes**: Each entity must have a unique `reset_password_route_name`. The bundle validates this at configuration time and will throw an error if duplicates are found.

2. **Duplicate `notified_routes` across entities**: Literals must not be duplicated unless the same literal appears in `excluded_notified_routes` for both entities. Entries that are **glob or regex patterns** (wildcards or delimited PCRE) are **not** checked for duplicate literals across entities, because overlap can only be approximated at runtime.

3. **Route Conflicts**: While `notified_routes` can overlap between entities, it's recommended to use entity-specific routes or properly configure `excluded_notified_routes` to avoid conflicts.

4. **Entity Matching**: The bundle automatically matches the current authenticated user to the correct entity configuration based on the user's class.

### Example: Multiple Entities

```yaml
nowo_password_policy:
    entities:
        # Regular users
        App\Entity\User:
            passwords_to_remember: 5
            expiry_days: 90
            reset_password_route_name: user_reset_password  # Must be unique
            notified_routes: 
                - user_dashboard
                - user_profile
            excluded_notified_routes: 
                - user_logout
                - user_reset_password
        
        # Administrators with stricter policy
        App\Entity\Admin:
            passwords_to_remember: 10
            expiry_days: 30
            reset_password_route_name: admin_reset_password  # Must be unique
            notified_routes: 
                - admin_dashboard
                - admin_settings
            excluded_notified_routes: 
                - admin_logout
                - admin_reset_password
        
        # API users with different policy
        App\Entity\ApiUser:
            passwords_to_remember: 3
            expiry_days: 180
            reset_password_route_name: api_reset_password  # Must be unique
            notified_routes: []
            excluded_notified_routes: 
                - api_login
                - api_logout
    expiry_listener:
        priority: 0
        redirect_on_expiry: false
    enable_logging: true
    log_level: info
    enable_cache: true
    cache_ttl: 3600
```

### Validation

The bundle automatically validates:
- ✅ Each entity has a unique `reset_password_route_name`
- ✅ No duplicate `notified_routes` across entities (warns if found)
- ✅ All route names are valid strings
- ✅ Entity classes exist and implement `HasPasswordPolicyInterface`

If validation fails, a `ConfigurationException` is thrown with a clear error message indicating which entities have conflicts.

## Events

The bundle dispatches custom Symfony events that you can listen to for extending functionality. For complete documentation on events, including detailed examples and integration patterns, see [Events Documentation](EVENTS.md).

**Quick Reference**:
- **`PasswordExpiredEvent`**: Dispatched when a password expiry is detected
- **`PasswordHistoryCreatedEvent`**: Dispatched when a password history entry is created
- **`PasswordChangedEvent`**: Dispatched when a password is changed
- **`PasswordReuseAttemptedEvent`**: Dispatched when a user attempts to reuse an old password

See [Events Documentation](EVENTS.md) for complete details, examples, and best practices.

## Best Practices

1. **Set appropriate expiry days**: Balance security with user experience
2. **Keep `notified_routes` minimal**: Enforce expiry only on routes where users must change an expired password (see [Route configuration recommendations](#route-configuration-recommendations))
3. **Prefer literal route names**: Use exact route names in `notified_routes`; reserve globs and regex for genuine shared prefixes
4. **Exclude auth and API routes**: Add login, logout, password reset, and API routes to `excluded_notified_routes` to avoid redirect loops and blocked flows
5. **Use meaningful route names**: Make configuration self-documenting
6. **Enable redirect on expiry**: Set `redirect_on_expiry: true` to automatically redirect users to password reset page
7. **Validate route names**: Ensure `reset_password_route_name` and all route names in `notified_routes` exist in your application
8. **Enable logging**: Use `enable_logging: true` and configure appropriate `log_level` for debugging and auditing
9. **Enable cache for performance**: Use `enable_cache: true` in production to improve performance. Cache is automatically invalidated on password changes.
10. **Unique routes for multiple entities**: When configuring multiple entities, ensure each has a unique `reset_password_route_name` to avoid conflicts.
11. **Listen to events**: Use custom events to extend functionality (notifications, external logging, etc.)
12. **Test expiry behaviour**: Ensure expiry works correctly in your application flow
13. **Use Symfony Flex Recipe**: Let Flex automatically create the configuration file
14. **Test with demos**: Use the included demo projects to understand bundle behaviour
15. **Multi-pod / FrankenPHP**: Use `flash_throttle_storage: cache` with Redis or Memcached for `once_per_session` and `interval` (see [complete examples](#expiry-flash-and-throttle-storage--complete-examples))

## Configuration examples reference

| Example | Location |
|---------|----------|
| All flash strategies + Redis/Memcached/session/custom | [`docs/examples/expiry-flash-and-cache.yaml`](examples/expiry-flash-and-cache.yaml) |
| Inline documentation | [Expiry flash and throttle storage — complete examples](#expiry-flash-and-throttle-storage--complete-examples) |
| Demo (commented snippets) | `demo/symfony8/config/packages/nowo_password_policy.yaml` and `cache.yaml` |

## Demo Projects

The bundle includes a demo project for Symfony 8 that demonstrates:
- Complete CRUD interface for user management
- Password change functionality with validation
- Visual password expiry status indicators
- Password history tracking
- Commented configuration examples for expiry flash strategies and cache backends (Redis, Memcached)
- Database setup with migrations and fixtures

See [demo/README.md](../demo/README.md) for more information on running the demos.

## Runtime settings (REQ-RUNTIME-004)

**None DB-capable; every setting is env-only.** This is the documentation-only path of REQ-RUNTIME-004 (rule 6). Expiry,
history and reuse checks are security controls: a stored value could switch them off or weaken them. The other keys are
arguments and tags of the listeners, fixed when the container is built.

| Key | Type | Default | Secret | Env-only | Why env-only |
| --- | --- | --- | --- | --- | --- |
| `entities.<class>.expiry_days` | int | `90` | no | yes | **security control**: when a password expires |
| `entities.<class>.passwords_to_remember` | int | `3` | no | yes | **security control**: how many old passwords are refused; older history rows are deleted |
| `entities.<class>.detect_password_extensions`, `.extension_min_length` | bool / int | `false` / `4` | no | yes | **security control**: whether a small variation of an old password is refused |
| `entities.<class>.history_listener`, `.password_change_lock` | bool | `true` | no | yes | **security control** and compile-time wiring: whether the Doctrine listener records the history and locks the row during a password change |
| `entities.<class>.notified_routes`, `.excluded_notified_routes` | list | `[]` | no | yes | **security control**: on which routes expiry is enforced; validated when the container is built |
| `entities.<class>.reset_password_route_name`, `.reset_password_route_pattern` | string / string\|null | required / `null` | no | yes | compile-time wiring: target of the redirect, validated when the container is built |
| `entities.<class>.password_field`, `.password_history_field` | string | `password` / `passwordHistory` | no | yes | compile-time wiring: entity properties |
| `expire_when_never_changed` | bool | `false` | no | yes | **security control**: whether an unknown change date counts as expired |
| `expiry_listener.redirect_on_expiry` | bool | `false` | no | yes | **security control**: whether an expired password forces the user to the reset page |
| `expiry_listener.priority` | int | `0` | no | yes | compile-time wiring: position of the listener relative to the firewall |
| `expiry_listener.flash_strategy`, `.flash_interval_minutes` | enum / int (≥ 1, min) | `always` / `30` | no | yes | listener argument: how often the user is told that the password expired |
| `expiry_listener.flash_throttle_storage`, `.flash_throttle_cache_service`, `.flash_throttle_storage_service` | enum / string / string\|null | `session` / `cache.app` / `null` | no | yes | compile-time wiring: which service keeps the throttle state |
| `expiry_listener.flash_throttle_cache_ttl` | int (≥ 60, s) | `86400` | no | yes | argument of the cache storage service, registered when the container is built |
| `expiry_listener.error_msg.text`, `.type` | string or map / string | the translation keys `nowo_password_policy.title` and `nowo_password_policy.message` / `error` | no | yes | listener argument; change the wording through the translations |
| `expiry_listener.lock_route` | string | none | no | yes | deprecated; use `redirect_on_expiry` and `reset_password_route_name` |
| `enable_logging`, `log_level` | bool / string | `true` / `info` | no | yes | **security control**: whether expiry, change and reuse events leave a trace in the log |
| `enable_cache`, `cache_ttl` | bool / int (s) | `false` / `3600` | no | yes | **security control**: how long an expiry decision may be reused |
| `personal_data.enabled`, `.subject_resolver` | bool / string\|null | `true` / `null` | no | yes | compile-time wiring: whether the UserKit `password_history` eraser and export provider are registered (the bundle's own erasure / export ports always are), and which subject resolver is used |

The bundle owns no secret.
