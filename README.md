# Password Policy Bundle

[![CI](https://github.com/nowo-tech/PasswordPolicyBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/PasswordPolicyBundle/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/password-policy-bundle.svg?style=flat)](https://packagist.org/packages/nowo-tech/password-policy-bundle) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/password-policy-bundle.svg)](https://packagist.org/packages/nowo-tech/password-policy-bundle) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-6.4%2B%20%7C%207.0%2B%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/PasswordPolicyBundle.svg?style=social&label=Star)](https://github.com/nowo-tech/PasswordPolicyBundle) [![Coverage](https://img.shields.io/badge/Coverage-99.56%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** Give it a star on GitHub! It helps us maintain and improve the project.

Symfony bundle for password policy enforcements including password history, expiry, and validation.

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly**.

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/demo/password-expired-flash.webp" alt="Expired password: the expiry listener flash after login" />
      <br /><sub>Expiry listener — notice right after login</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/demo/demo-users-management.webp" alt="Users list with Active, Expiring Soon and Expired password status" />
      <br /><sub>Password status per user — active, expiring soon, expired</sub>
    </td>
  </tr>
</table>

## Table of contents

- [Features](#features)
- [Installation](#installation)
- [Requirements](#requirements)
- [Configuration](#configuration)
- [Configuration Options](#configuration-options)
- [How It Works](#how-it-works)
- [Usage Examples](#usage-examples)
- [Demo Projects](#demo-projects)
- [Development](#development)
- [Code Quality](#code-quality)
- [CI/CD](#cicd)
- [Documentation](#documentation)
- [Testing](#testing)
- [Tests and coverage](#tests-and-coverage)
- [License](#license)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [Author](#author)

## Features

- ✅ **Password History Tracking** - Prevents users from reusing old passwords
- ✅ **Password Expiry Enforcement** - Forces password changes after a specified period
- ✅ **Configurable Password Policies** - Per-entity configuration for different policies
- ✅ **Doctrine Lifecycle Events Integration** - Automatic password history tracking
- ✅ **Customizable Expiry Notifications** - Configurable routes and flash messages
- ✅ **Validator Constraint** - Symfony validator for password policy validation
- ✅ **Logging System** - Comprehensive logging for password policy events (configurable levels)
- ✅ **Custom Events** - Symfony events for extensibility (PasswordExpiredEvent, PasswordChangedEvent, etc.)
- ✅ **Performance Cache** - Optional caching for password expiry checks with automatic invalidation
- ✅ **Multiple Entities Support** - Configure different password policies for different user types with validation
- ✅ **Clock-based time** — optional `Psr\Clock\ClockInterface` for expiry, history, and validator (testable; REQ-DI-001)
- ✅ **GDPR erasure and export** — personal-data ports for the password history (change dates only, never hashes) with an automatic UserKit bridge; see [USAGE](docs/USAGE.md#gdpr-erasure-and-export)
- ✅ **Flexible Configuration** - Works out of the box with sensible defaults
- ✅ **Modern Symfony Support** - Compatible with Symfony 6, 7, and 8
- ✅ **Complete Documentation** - Comprehensive PHPDoc comments in English
- ✅ **Demo Project** - Full-featured Symfony 8 demo with visual expiry indicators

**FrankenPHP:** The demo uses a **single PHP service** (FrankenPHP, no nginx). `FRANKENPHP_MODE` in `demo/symfony8/.env` selects the Caddyfile: **`worker`** (default, `php_server { worker … }`, the mode the bundle is audited for) or **`classic`** (`Caddyfile.dev`, one PHP process per request); see [docs/DEMO-FRANKENPHP.md](docs/DEMO-FRANKENPHP.md#switching-classic-vs-worker-frankenphp_mode). Access the demo at `http://localhost:PORT` (see `demo/README.md` and `.env`).

## Installation

```bash
composer require nowo-tech/password-policy-bundle
```

Then, register the bundle in your `config/bundles.php`:

```php
<?php

return [
  // ...
  Nowo\PasswordPolicyBundle\NowoPasswordPolicyBundle::class => ['all' => true],
];
```

## Requirements

- PHP >= 8.2, < 8.7
- Symfony >= 6.4 || >= 7.0 || >= 8.0
- **Doctrine ORM** — `doctrine/orm` and `doctrine/collections` are declared by this package; the app must also enable `doctrine/doctrine-bundle` so the bundle’s Doctrine listeners are registered.
- **Symfony Security** — `symfony/security-core` and `symfony/password-hasher` are declared by this package (token storage and password hasher services come from SecurityBundle).
- nesbot/carbon `^3.9` (declared in this package)

**Optional dependencies**:
- Symfony Cache Component (`symfony/cache`) — required only if `enable_cache: true` is used (`cache.app` must exist; Symfony Framework provides it by default).

## Configuration
### Step 1: Implement Required Interfaces

1. Implement `Nowo\PasswordPolicyBundle\Model\HasPasswordPolicyInterface` in the entities that you want to support password policies.

2. Implement `Nowo\PasswordPolicyBundle\Model\PasswordHistoryInterface` in a new entity that will hold the password history records.

### Step 2: Add Validation Constraint

Add `@PasswordPolicy()` validation rules to your `$plainPassword` field:

```php
use Nowo\PasswordPolicyBundle\Validator\PasswordPolicy;

class User implements HasPasswordPolicyInterface
{
  /**
   * @PasswordPolicy()
   */
  private ?string $plainPassword = null;
  
  // ... rest of your entity
}
```

### Step 3: Configure Bundle

You **must** define at least one entity under `nowo_password_policy.entities` (each needs `reset_password_route_name`, etc.). The Symfony Config tree marks **`entities` as required**; without it, the container will not compile.

Default values exist for many keys (password field names, `expiry_days`, `expiry_listener.redirect_on_expiry`, logging, cache flags — see `Configuration.php` and [docs/CONFIGURATION.md](docs/CONFIGURATION.md)), but **not** for the entity list itself.

**Important**: A `config/packages/nowo_password_policy.yaml` file is **optional only in the sense** that Flex may create it for you — you still need the **`entities`** section with your `App\Entity\…` classes.

#### Symfony Flex Recipe (Automatic - Recommended)

**If the bundle is installed via Symfony Flex** (from Packagist), the configuration file will be created **automatically** during `composer require`:
- `config/packages/nowo_password_policy.yaml` (configuration with example comments)

**You don't need to do anything else** - the file is created automatically with helpful comments.

**Note**: Flex Recipes only work when the bundle is published in the official Symfony Flex repository (Packagist). If you're using a private bundle or installing from a Git repository, Flex Recipes won't work and you'll need to create the configuration file manually.

#### Manual Configuration

If you're installing manually or want to customize the configuration, create `config/packages/nowo_password_policy.yaml`:

Configure how Password policy will behave on every entity:

```yaml
nowo_password_policy:
  entities:
    # The entity class implementing HasPasswordPolicyInterface
    App\Entity\User:
      # The route where the user will be notified when password is expired
      notified_routes: 
        - user_profile
        - user_settings
      # These routes will be excluded from the expiry check
      excluded_notified_routes: 
        - user_logout
      # Which is the password property in the entity (defaults to 'password')
      password_field: password
      
      # Password history property in the entity (defaults to 'passwordHistory')
      password_history_field: passwordHistory
      
      # How many password changes to track (defaults to 3)
      passwords_to_remember: 5
      
      # Force expiry of the password in that many days (defaults to 90)
      expiry_days: 60
      
      # Route name for password reset (required)
      reset_password_route_name: user_reset_password
      
      # Enable detection of password extensions (optional, default: false)
      # Detects when users add numbers or characters to old passwords
      # Example: If user had "password" and tries "password123", it will be detected
      detect_password_extensions: false
      extension_min_length: 4 # Minimum length of base password for extension detection
  expiry_listener:
    # You can change the expiry listener priority
    priority: 0
    # If true, automatically redirects to reset_password_route_name when password expires
    redirect_on_expiry: false
    error_msg:
      text:
        title: 'Your password expired.'
        message: 'You need to change it'
      type: 'error'
  # Enable logging for password policy events
  enable_logging: true
  # Logging level: debug, info, notice, warning, error
  log_level: info
```

## Configuration Options

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `password_field` | `string` | `'password'` | The password property name in the entity |
| `password_history_field` | `string` | `'passwordHistory'` | The password history property name in the entity |
| `passwords_to_remember` | `int` | `3` | How many previous passwords to track |
| `expiry_days` | `int` | `90` | Number of days before password expires |
| `reset_password_route_name` | `string` | **required** | Fallback route name for password reset (required) |
| `reset_password_route_pattern` | `string` \| `null` | `null` | Optional pattern to pick the reset route from the router (first match, alphabetical order); see [CONFIGURATION.md](docs/CONFIGURATION.md) |
| `notified_routes` | `array` | `[]` | Route names or patterns where expiry is enforced. Keep the list minimal; see [route configuration recommendations](docs/CONFIGURATION.md#route-configuration-recommendations) |
| `excluded_notified_routes` | `array` | `[]` | Routes excluded from expiry handling (login, logout, reset, APIs). See [CONFIGURATION.md](docs/CONFIGURATION.md#route-configuration-recommendations) |
| `detect_password_extensions` | `bool` | `false` | Detect trivial extensions (e.g. `password123` from `password`). Each check runs password verification against history; keep disabled unless required (see [Password History](docs/CONFIGURATION.md#password-history)) |
| `extension_min_length` | `int` | `4` | Minimum length of base password to consider for extension detection |
| `expiry_listener.priority` | `int` | `0` | Priority of the expiry listener |
| `expiry_listener.redirect_on_expiry` | `bool` | `false` | If `true`, redirect to the resolved reset route when password is expired |
| `expiry_listener.flash_strategy` | `string` | `'always'` | How often to add the expiry flash: `always`, `once_per_session`, `interval`, `never` |
| `expiry_listener.flash_interval_minutes` | `int` | `30` | Minutes between flashes when `flash_strategy` is `interval` |
| `expiry_listener.flash_throttle_storage` | `string` | `'session'` | `session` or `cache` (Redis/Memcached) for multi-pod / FrankenPHP |
| `expiry_listener.flash_throttle_cache_service` | `string` | `'cache.app'` | Cache pool service id when using `cache` storage |
| `expiry_listener.lock_route` | `string` | - | **Deprecated** — use `redirect_on_expiry` + `reset_password_route_name` |
| `expiry_listener.error_msg.text` | `array` or `string` | keys `nowo_password_policy.title` / `.message` (defaults) | Flash title/message (supports translation keys) |
| `expiry_listener.error_msg.type` | `string` | `'error'` | Flash message type |
| `enable_cache` | `bool` | `false` | Cache expiry checks (needs `cache.app`) |
| `cache_ttl` | `int` | `3600` | TTL in seconds when `enable_cache` is true |

## How It Works
### Password History

The bundle uses Doctrine lifecycle events to create password history and set last password change on the target entities. When a password is changed:

1. The old password is stored in the password history
2. The `passwordChangedAt` timestamp is updated
3. Only the configured number of previous passwords are kept

### Password Expiry

Expiry works by checking the last password change on **notified** routes (each entry can be a literal route name, a glob, or a regex; see [docs/CONFIGURATION.md](docs/CONFIGURATION.md#route-name-patterns)). Prefer **literal** route names, keep `notified_routes` minimal, and use `excluded_notified_routes` for login, logout, reset, and API routes — see [route configuration recommendations](docs/CONFIGURATION.md#route-configuration-recommendations).

1. On each main request to a **locked** (notified) route, the bundle checks if the password has expired
2. If expired, a flash message is shown (with optional translation via `expiry_listener.error_msg`)
3. If `expiry_listener.redirect_on_expiry` is **true**, the user is **redirected** to the resolved reset route (`reset_password_route_pattern` if configured, otherwise `reset_password_route_name`; not the deprecated `lock_route`)
4. If `redirect_on_expiry` is **false**, only the flash is shown — the request continues (adjust routes/notifications to match your UX)

**Important**: The library uses Doctrine lifecycle events (`onFlush`) to create password history and set last password change. You must be aware that any entity changes after the recalculation will not be persisted to the database.

### Password Reuse and Extension Detection

The bundle prevents users from reusing old passwords and can optionally detect password extensions:

1. **Exact Match Detection**: Checks if the new password exactly matches any password in history
  - Uses `password_verify()` for reliable hash comparison
  - Works with bcrypt, argon2, and Symfony's password hashers
  - Always enabled by default

2. **Extension Detection** (optional): Detects when a new password is an extension of an old password
  - Detects common patterns: adding numbers (0-999) or special characters (!, @, #, $, %) to the beginning or end
  - Example: If user had "password" and tries "password123", it will be detected and rejected
  - Can be enabled per entity in YAML configuration or per field using constraint attributes
  - Configurable minimum length for the base password (default: 4 characters)

**How Extension Detection Works**:
- The bundle tries removing common suffixes/prefixes from the new password
- It then verifies if the resulting base password matches any password in history
- This prevents users from simply adding numbers or characters to their old passwords

## Usage Examples
### Basic Entity Implementation

```php
use Doctrine\ORM\Mapping as ORM;
use Nowo\PasswordPolicyBundle\Model\HasPasswordPolicyInterface;
use Nowo\PasswordPolicyBundle\Model\PasswordHistoryInterface;
use Nowo\PasswordPolicyBundle\Validator\PasswordPolicy;

#[ORM\Entity]
class User implements HasPasswordPolicyInterface
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;
  
  #[ORM\Column]
  private string $password;
  
  #[ORM\Column(type: 'datetime', nullable: true)]
  private ?\DateTime $passwordChangedAt = null;
  
  #[ORM\OneToMany(targetEntity: UserPasswordHistory::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
  private Collection $passwordHistory;
  
  #[PasswordPolicy(
      detectExtensions: true,
      extensionMinLength: 4,
      extensionMessage: 'Cannot use an extension of an old password',
  )]
  private ?string $plainPassword = null;
  
  public function getId(): ?int
  {
    return $this->id;
  }
  
  public function getPassword(): string
  {
    return $this->password;
  }
  
  public function setPassword(string $password): self
  {
    $this->password = $password;
    return $this;
  }
  
  public function getPasswordChangedAt(): ?\DateTime
  {
    return $this->passwordChangedAt;
  }
  
  public function setPasswordChangedAt(\DateTime $dateTime): self
  {
    $this->passwordChangedAt = $dateTime;
    return $this;
  }
  
  public function getPasswordHistory(): Collection
  {
    return $this->passwordHistory;
  }
  
  public function addPasswordHistory(PasswordHistoryInterface $passwordHistory): static
  {
    if (!$this->passwordHistory->contains($passwordHistory)) {
      $this->passwordHistory->add($passwordHistory);
    }
    return $this;
  }
  
  public function removePasswordHistory(PasswordHistoryInterface $passwordHistory): static
  {
    if ($this->passwordHistory->contains($passwordHistory)) {
      $this->passwordHistory->removeElement($passwordHistory);
    }
    return $this;
  }
}
```

### Password History Entity

```php
use Doctrine\ORM\Mapping as ORM;
use Nowo\PasswordPolicyBundle\Model\PasswordHistoryInterface;

#[ORM\Entity]
class UserPasswordHistory implements PasswordHistoryInterface
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;
  
  #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'passwordHistory')]
  private User $user;
  
  #[ORM\Column]
  private string $password;
  
  #[ORM\Column(type: 'string', nullable: true)]
  private ?string $salt = null;
  
  #[ORM\Column(type: 'datetime')]
  private \DateTime $createdAt;
  
  public function getId(): ?int
  {
    return $this->id;
  }
  
  public function getPassword(): string
  {
    return $this->password;
  }
  
  public function setPassword(string $password): self
  {
    $this->password = $password;
    return $this;
  }
  
  public function getSalt(): ?string
  {
    return $this->salt;
  }
  
  public function setSalt(?string $salt): self
  {
    $this->salt = $salt;
    return $this;
  }
  
  public function getCreatedAt(): \DateTime
  {
    return $this->createdAt;
  }
  
  public function setCreatedAt(\DateTime $createdAt): self
  {
    $this->createdAt = $createdAt;
    return $this;
  }
}
```

## Demo Projects

The bundle includes a complete demo project for Symfony 8. It includes:

- **MySQL Database**: Isolated database per demo with migrations and initial data
- **Authentication System**: Complete login system with Symfony Security
 - Form-based authentication
 - User session management
 - Login/logout functionality
 - Visual user indicators in the interface
- **CRUD Interface**: Full user management interface to test password policies
- **Password Expiry Notifications**: Visual banners and indicators showing password expiry status
 - Prominent alerts for expired passwords
 - Warnings for passwords expiring soon
 - Flash messages with test credentials information
- **Initial Data**: Pre-configured users with different password expiry states:
 - `expired@example.com` / `expired123` - Password expired 100 days ago (triggers expiry listener)
 - `demo@example.com` / `demo123` - Password expiring soon (85 days old, expires in 5 days)
 - `admin@example.com` / `admin123` - Recently changed password (active)
- **Password History**: Complete password history tracking with timestamps
- **Docker Setup**: Complete Docker Compose configuration

### Screenshots (Symfony 8 demo)

The screenshots at the top of this README come from the demo: signing in as `expired@example.com` shows the expiry listener flash, and the users list shows each password status (Active, Expiring Soon, Expired). Refresh them with `make -C demo/symfony8 demo-screenshots`; `make -C demo/symfony8 test-e2e` runs the Playwright happy path.

### Running the Demo

```bash
cd demo
make up-symfony8   # Start Symfony 8 demo (includes automatic setup)
```

The `make up-*` command automatically:
- Install Composer dependencies
- Copy updated bundle files to vendor directory
- Create database and run migrations
- Set up initial data with password history

Access the demo at `http://localhost:8003` (port from `demo/symfony8/.env`).

### Testing Password Expiry

1. **Login**: Access `/` (root) and authenticate with `expired@example.com` / `expired123`
2. **Navigate**: After login, you'll be redirected to `/home` - the password expiry listener will trigger
3. **See Warning**: A flash message will appear indicating the password has expired
4. **Test Other Users**: Try logging in with other demo users to see different expiry states
5. **CRUD Access**: The user management CRUD (`/user/*`) requires authentication - you'll be redirected to login if not authenticated

Use the CRUD interface to:
- View password expiry status with visual indicators
- See password expiry warnings and notifications
- Create users with passwords
- Change passwords (tests password history validation)
- View complete password history with timestamps
- Test password expiry enforcement with authentication

For more information, see [demo/README.md](demo/README.md).

## Development
### Using Docker (Recommended)

```bash
# Start the container
make up

# Install dependencies
make install

# Run tests (inside container)
make test

# Run tests with coverage (inside container)
make test-coverage

# Run all QA checks (inside container)
make qa
```

**Note**: All commands execute inside the Docker container. The Makefile automatically handles container management and command execution.

## Code Quality

The bundle uses PHP-CS-Fixer to enforce code style (PSR-12).

```bash
# Check code style
composer cs-check

# Fix code style
composer cs-fix
```

## CI/CD

The bundle uses GitHub Actions for continuous integration:

- **Tests**: Runs on PHP 8.1, 8.2, 8.3, 8.4, and 8.5 with Symfony 6.4, 7.0, and 8.0
- **Code Style**: Automatically fixes code style on push
- **Coverage**: Validates code coverage requirements

See `.github/workflows/ci.yml` for details.

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md)
- [Architecture: ports, extension points, Symfony and DDD hosts](docs/ARCHITECTURE.md)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)

### Additional documentation

- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [Expiry flash & cache examples](docs/examples/expiry-flash-and-cache.yaml) (Redis, Memcached, session, custom storage)
- [GitHub Actions CI requirements](docs/GITHUB_CI.md) — REQ-GIT-001 CI hygiene and history cleanup
- [Demo with FrankenPHP (development and production)](docs/DEMO-FRANKENPHP.md) — Run the Symfony 8 demo in dev (no cache) or production (worker)
- [Concurrency (REQ-RUNTIME-003)](docs/CONCURRENCY.md) — Write paths, the password-change lock, conflict codes and host options
- [FrankenPHP worker audit](docs/FRANKENPHP-WORKER-AUDIT.md) — Compatibility with worker mode when the kernel is not reset (`reset_kernel: false`)
- [Events](docs/EVENTS.md) — Custom events and event listeners

## Testing

The bundle includes comprehensive test coverage. All tests are located in the `tests/` directory.

**Important**: Tests must be run inside the Docker container. Use the Makefile commands:

```bash
# Start the Docker container (if not already running)
make up

# Run all tests (inside container)
make test

# Run tests with coverage report (inside container)
make test-coverage

# View coverage report (after test-coverage)
# The coverage report is generated in the coverage/ directory
# Open coverage/index.html in your browser
```

**Note**: The `make test` and `make test-coverage` commands automatically execute the tests inside the PHP container created by `docker-compose.yml`. Do not run `composer test` or `composer test-coverage` directly on your host machine - always use the Makefile commands.

## Tests and coverage

- Tests: PHPUnit (PHP)
- PHP: 99.56% (lines, 1577/1584, CI run 49977827940 on `main`)
- CI coverage gates (`.github/workflows/ci.yml`): the **Code Coverage** job (full dev dependencies, UserKit included) enforces ≥ 99%; the legacy **PHP 8.2 - Symfony 7.0** cell enforces its real floor ≥ 97%, because UserKit (Symfony ≥ 7.4) cannot be installed there and its adapters stay unloaded.
- TS/JS: N/A
- Python: N/A

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.

## Contributing

Please see [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md) for details on how to contribute to this project.

## Changelog

Please see [docs/CHANGELOG.md](docs/CHANGELOG.md) for version history.

## Author

Created by [Héctor Franco Aceituno](https://github.com/HecFranco) at [Nowo.tech](https://nowo.tech)

