# Implementation Plan: Base Structure for DDD/Hexagonal Architecture

## Overview

Establish the foundational infrastructure for a Symfony 8.0 project following DDD (Domain-Driven Design) and Hexagonal Architecture principles.

**Note:** This plan uses the `symfony-ddd-hexagonal` skill which contains the abstract Value Objects and coding conventions. Those details are NOT duplicated here to avoid redundancy during implementation.

---

## Phase 1: Composer Dependencies

### 1.1 Production Packages

```bash
composer require symfony/validator
composer require symfony/serializer
composer require doctrine/dbal
composer require twig
```

**Purpose:**
- `symfony/validator`: Request payload validation
- `symfony/serializer`: DTO serialization
- `doctrine/dbal`: Database persistence (MySQL repositories)
- `twig`: Basic HTML frontend

### 1.2 Development Packages

```bash
composer require --dev phpunit/phpunit ^11.0
composer require --dev symfony/browser-kit
composer require --dev symfony/css-selector
```

**Purpose:**
- `phpunit/phpunit`: Testing framework
- `symfony/browser-kit` + `symfony/css-selector`: HTTP testing utilities

---

## Phase 2: Directory Structure

### 2.1 Complete Directory Tree

```
src/
└── App/
    ├── Portfolio/                    # Portfolio Bounded Context
    │   ├── Application/
    │   │   └── Service/
    │   ├── Domain/
    │   │   ├── ValueObject/
    │   │   ├── Portfolio.php
    │   │   ├── Allocation.php
    │   │   ├── Repository/
    │   │   └── Service/
    │   ├── Infrastructure/
    │   │   └── Persistence/
    │   └── Entrypoint/
    │       └── Http/
    │
    └── Order/                        # Order Bounded Context
        └── [same structure as Portfolio]
│
└── Shared/                           # Shared abstractions (NO entities)
    ├── Domain/
    │   └── Model/
    │       └── ValueObject/          # Abstract base VOs (from skill)
    │
    └── Entrypoint/
        └── Http/
            ├── BaseController.php
            └── ApiResponse.php

templates/
├── base.html.twig
├── portfolio/
│   └── index.html.twig
└── order/
    └── index.html.twig

tests/
├── Shared/
│   └── Domain/
│       └── Model/
│           └── ValueObject/
├── App/
│   ├── Portfolio/
│   │   ├── Domain/
│   │   ├── Infrastructure/
│   │   └── Entrypoint/Http/
│   └── Order/
│       └── [same structure]
│
└── bootstrap.php
```

### 2.2 Key Principles

**Bounded Context Structure:**
- `src/App/{BoundedContext}/{Layer}/`
- Each context (Portfolio, Order) is completely independent
- NO shared entities between contexts

**Layer Responsibilities:**
- **Application/**: Services that coordinate but don't modify business logic
- **Domain/**: Business logic, entities, value objects, repository interfaces
- **Infrastructure/**: Technical implementations (MySQL repositories)
- **Entrypoint/**: Controllers, CLI commands (elevated for discoverability)

**Shared Layer:**
- Contains ONLY abstractions (base VOs, base classes)
- NO business logic
- NO entities (each context has its own)

---

## Phase 3: Shared Layer Structure

### 3.1 Create Abstract Value Objects Directory

**Location:** `src/Shared/Domain/Model/ValueObject/`

**Files to create** (content from `symfony-ddd-hexagonal` skill):
- `ValueObject.php` - Base interface
- `IntValueObject.php` - Integer values (IDs, quantities, shares)
- `StringValueObject.php` - String values (names, codes, status)
- `UuidValueObject.php` - UUID values
- `DateTimeValueObject.php` - Timestamps
- `DateTimeRangeValueObject.php` - Date ranges

**Implementation:** Use the `symfony-ddd-hexagonal` skill reference files during implementation.

### 3.2 Create Base Classes

**Location:** `src/Shared/Entrypoint/Http/`

#### BaseController.php
Base controller extending `AbstractController` with:
- `responseEmpty(int $status): JsonResponse`
- `responseCreated(mixed $data): JsonResponse`
- `responseBadRequest(string $message): JsonResponse`
- `responseNotFound(string $message): JsonResponse`
- `responseMethodNotAllowed(): JsonResponse`
- `responseServerError(string $message): JsonResponse`
- `getJsonRequestBody(Request $request): array`

#### ApiResponse.php (optional)
Static helper for standardized responses:
- `ApiResponse::empty(int $status)`
- `ApiResponse::created(mixed $data)`
- `ApiResponse::badRequest(string $message)`
- `ApiResponse::notFound(string $message)`
- `ApiResponse::methodNotAllowed()`
- `ApiResponse::serverError(string $message)`

---

## Phase 4: Database Configuration

### 4.1 Doctrine DBAL Configuration

**Location:** `config/packages/doctrine.yaml`

```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
        driver: 'pdo_mysql'
        server_version: '8.0'
        charset: utf8mb4
        default_table_options:
            charset: utf8mb4
            collate: utf8mb4_unicode_ci
```

### 4.2 Environment Variables

**Location:** `.env`

```env
DATABASE_URL="mysql://root:password@127.0.0.1:3306/finizens?serverVersion=8.0&charset=utf8mb4"
```

**Location:** `.env.test`

```env
DATABASE_URL="mysql://root:password@127.0.0.1:3306/finizens_test?serverVersion=8.0&charset=utf8mb4"
```

### 4.3 Repository Naming Convention

Following `symfony-ddd-hexagonal` conventions:
- Interface: `src/App/{Context}/Domain/Repository/{Entity}Repository.php`
- Implementation: `src/App/{Context}/Infrastructure/Persistence/Mysql{Entity}Repository.php`

---

## Phase 5: Twig Configuration

### 5.1 Twig Setup

**Location:** `config/packages/twig.yaml`

```yaml
twig:
    default_path: '%kernel.project_dir%/templates'
    strict_variables: true
    exception_controller: null
```

### 5.2 Base Template

**Location:** `templates/base.html.twig`

Create base HTML template with:
- Responsive viewport meta tag
- CSS styles for: layout, buttons, forms, alerts, tables, navigation
- Navigation menu with links to: Home, Portfolios, Orders
- JavaScript helper functions:
  - `apiRequest(url, options)` - Fetch wrapper with JSON headers
  - `showAlert(message, type)` - Display temporary alert messages
- Blocks for: `title`, `content`, `scripts`

---

## Phase 6: PHPUnit Configuration

### 6.1 PHPUnit Configuration File

**Location:** `phpunit.xml.dist`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="tests/bootstrap.php"
         colors="true"
         beStrictAboutOutputDuringTests="true"
         failOnRisky="true"
         failOnWarning="true"
         cacheDirectory=".phpunit.cache"
         executionOrder="depends,defects"
>
    <php>
        <ini name="display_errors" value="1"/>
        <ini name="error_reporting" value="-1"/>
        <server name="APP_ENV" value="test" force="true"/>
        <server name="KERNEL_CLASS" value="App\Kernel"/>
        <env name="DATABASE_URL" value="mysql://root:password@127.0.0.1:3306/finizens_test?serverVersion=8.0"/>
    </php>

    <testsuites>
        <testsuite name="Shared">
            <directory>tests/Shared</directory>
        </testsuite>
        <testsuite name="Portfolio">
            <directory>tests/App/Portfolio</directory>
        </testsuite>
        <testsuite name="Order">
            <directory>tests/App/Order</directory>
        </testsuite>
    </testsuites>

    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

### 6.2 Test Bootstrap

**Location:** `tests/bootstrap.php`

```php
<?php
declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (file_exists(dirname(__DIR__).'/config/bootstrap.php')) {
    require dirname(__DIR__).'/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
```

### 6.3 Base Test Case Classes

**Location:** `tests/Shared/Infrastructure/TestCase/`

#### UnitTestCase.php
```php
<?php
declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\TestCase;

use PHPUnit\Framework\TestCase;

abstract class UnitTestCase extends TestCase
{
}
```

#### FunctionalTestCase.php
```php
<?php
declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\TestCase;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class FunctionalTestCase extends WebTestCase
{
}
```

---

## Phase 7: Service Container Configuration

### 7.1 Update services.yaml

**Location:** `config/services.yaml`

Ensure controllers are auto-registered:

```yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
        exclude:
            - '../src/Kernel.php'

    App\App\*\Entrypoint\Http\:
        resource: '../src/App/**/Entrypoint/Http/'
        tags: ['controller.service_arguments']
```

---

## Phase 8: Validation Configuration

### 8.1 Validator Setup

**Location:** `config/packages/validator.yaml`

```yaml
framework:
    validation:
        email_validation_mode: 'html5'

when@test:
    framework:
        validation:
            not_compromised_password: false
```

---

## Phase 9: Base Tests for Value Objects

### 9.1 Test Structure

**Location:** `tests/Shared/Domain/Model/ValueObject/`

Create test files for each abstract Value Object:
- `IntValueObjectTest.php` - Test `from()`, `value()`, `isBiggerThan()`, `equals()`
- `StringValueObjectTest.php` - Test `from()`, `value()`, `isEmpty()`, `length()`, `equals()`

**Note:** These tests verify the base VOs work correctly. Concrete VOs in each context will inherit this functionality.

---

## Phase 10: Documentation

### 10.1 Architecture Documentation

**Location:** `docs/ARCHITECTURE.md`

Document:
- DDD/Hexagonal Architecture overview
- Reference to `symfony-ddd-hexagonal` skill for conventions
- Bounded Contexts: Portfolio, Order
- Layer responsibilities
- Key patterns: Entities, Value Objects, Services, Repositories

### 10.2 Development Guidelines

**Location:** `docs/DEVELOPMENT.md`

Document:
- Code standards (`declare(strict_types=1)`, Value Objects vs primitives)
- Naming conventions (Services end with verb, single `execute()`)
- Testing commands
- Running the application

---

## Implementation Order

### Step 1: Install Dependencies (5 min)
```bash
composer require symfony/validator symfony/serializer doctrine/dbal twig
composer require --dev phpunit/phpunit symfony/browser-kit symfony/css-selector
```

### Step 2: Create Shared Value Objects (15 min)
Create directory structure and files from `symfony-ddd-hexagonal` skill reference.

### Step 3: Create Shared Base Classes (10 min)
Create `BaseController` and optional `ApiResponse`.

### Step 4: Configure Framework (10 min)
- Doctrine DBAL configuration
- Twig configuration
- Validator configuration
- Update `.env` files

### Step 5: Setup Templates (10 min)
Create `templates/base.html.twig`.

### Step 6: Setup Testing (15 min)
- `phpunit.xml.dist`
- `tests/bootstrap.php`
- Base test case classes
- Value Object tests

### Step 7: Documentation (5 min)
Create `ARCHITECTURE.md` and `DEVELOPMENT.md`.

### Step 8: Validation (5 min)
- Run `php bin/phpunit`
- Verify `declare(strict_types=1)` in all files
- Verify autoloading with `composer dump-autoload`

---

## Validation Checklist

- [ ] All composer packages installed successfully
- [ ] Database connection configured in `.env` and `.env.test`
- [ ] Shared Value Objects created (from skill reference)
- [ ] `BaseController` created with response helpers
- [ ] Twig configured with base template
- [ ] PHPUnit configured with test suites
- [ ] Base test cases created
- [ ] Value Object unit tests pass
- [ ] All files have `declare(strict_types=1)`
- [ ] `composer dump-autoload` runs without errors
- [ ] Documentation created

---

## Dependencies Summary

### Production
- `symfony/validator` ^8.0
- `symfony/serializer` ^8.0
- `doctrine/dbal` ^4.0
- `twig` ^3.0

### Development
- `phpunit/phpunit` ^11.0
- `symfony/browser-kit` ^8.0
- `symfony/css-selector` ^8.0

---

## Critical Files for Implementation

1. **src/Shared/Domain/Model/ValueObject/** - Abstract VOs (from skill)
2. **src/Shared/Entrypoint/Http/BaseController.php** - Base controller
3. **phpunit.xml.dist** - PHPUnit configuration
4. **templates/base.html.twig** - Base template with JS utilities
5. **config/packages/doctrine.yaml** - Database configuration

---

## Next Steps

After base structure is complete:

1. **Portfolio Context**: Implement Portfolio bounded context
2. **Order Context**: Implement Order bounded context
3. **Frontend**: Build Twig templates for UI
4. **Integration**: Test context interaction

**During feature implementation**, use the `symfony-ddd-hexagonal` skill for:
- Abstract Value Object reference
- Entity conventions
- Service conventions
- Repository conventions
