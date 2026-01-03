# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Symfony 8.0 project for the **Finizens FullStack Challenge** - A technical test implementing investment portfolio and order management using DDD/Hexagonal Architecture.

## What We're Building

### Features (from Gherkin specs)

1. **Create Portfolio** - PUT `/api/portfolios/{id}` with allocation data
2. **Create Order** - POST `/api/orders` to create buy/sell orders
3. **Complete Order** - PUT `/api/orders/{id}/complete` to execute orders
4. **Cancel Order** - PUT `/api/orders/{id}/cancel` to cancel orders
5. **Portfolio List** - GET `/portfolio` to view portfolios with allocations

## Architecture

### DDD / Hexagonal Architecture

This project follows strict **Domain-Driven Design** and **Hexagonal Architecture** patterns.

**Critical:** Use the `symfony-ddd-hexagonal` skill for all conventions. The skill contains:
- Abstract Value Objects (IntValueObject, StringValueObject, etc.)
- Entity patterns (private constructor, `create()` factory)
- Service patterns (end with verb, single `execute()` method)
- Repository naming conventions

### Structure

```
src/App/{BoundedContext}/
├── Application/Service/      # Coordination services (no business logic)
├── Domain/
│   ├── ValueObject/          # Concrete VOs extending Shared base classes
│   ├── Model/                # Entities (Portfolio, Allocation, Order)
│   ├── Repository/           # Repository interfaces
│   └── Service/              # Domain services (modify business logic)
├── Infrastructure/Persistence/ # Repository implementations (MysqlXxxRepository)
└── Entrypoint/Http/          # Controllers

src/Shared/                    # ONLY abstractions, NO entities
├── Domain/Model/ValueObject/ # Abstract base VOs
└── Entrypoint/Http/          # BaseController, ApiResponse
```

### Layer Rules

| Layer | Purpose | Example |
|-------|---------|---------|
| **Domain** | Business logic, entities, VOs, repository interfaces | `Portfolio`, `PortfolioCreator` |
| **Application** | Coordination only (no business logic modification) | `PortfolioFinder` |
| **Infrastructure** | Technical implementations | `MysqlPortfolioRepository` |
| **Entrypoint** | Controllers, CLI commands | `PortfolioController` |

## Implementation Status

- ✅ **Base Structure** - Completed (dependencies, directory structure, Shared VOs, base templates, tests)
- ✅ **Portfolio Feature** - Completed (PUT `/api/portfolios/{id}`, VOs, entities, repository, controller, tests)
- ⏳ **Order Features** - Pending

## Development Guidelines

### Symfony 8.0 Important Notes

#### Routing Attributes
**CRITICAL:** In Symfony 8.0, route attributes moved from `Annotation` to `Attribute` namespace.

**Incorrect (Symfony < 8.0):**
```php
use Symfony\Component\Routing\Annotation\Route;
```

**Correct (Symfony 8.0+):**
```php
use Symfony\Component\Routing\Attribute\Route;
```

Using the wrong namespace will cause routes to not be registered, resulting in `NotFoundHttpException` even when the controller exists.

### Use the symfony-ddd-hexagonal Skill

Always refer to the `symfony-ddd-hexagonal` skill when implementing:
- **Value Objects** - Extend from `IntValueObject`, `StringValueObject`, etc.
- **Entities** - Private constructor, single `create()` factory, only VOs as parameters
- **Services** - End with verb (`Creator`, `Finder`), single `execute()` method
- **Repositories** - `{Entity}Repository.php` interface, `Mysql{Entity}Repository.php` implementation

### Code Standards

```php
<?php
declare(strict_types=1);  // REQUIRED in all files

namespace App\App\Portfolio\Domain;

use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final class Portfolio
{
    private function __construct(
        private readonly PortfolioId $id  // Use VOs, not primitives
    ) {}

    public static function create(PortfolioId $id): self  // Single factory
    {
        return new self($id);
    }
}
```

## Package Management

**Always use pnpm** for Node.js dependencies. Never use npm.
- Use `pnpm dlx` or `pnpm exec` instead of `npx`

## Common Commands

### Development Server
```bash
php bin/console server:run
```

### Console Commands
```bash
php bin/console                      # List all commands
php bin/console debug:router         # List all routes
php bin/console cache:clear          # Clear cache
```

### Testing
```bash
php bin/phpunit                      # Run all tests
php bin/phpunit tests/Shared/        # Run Shared tests
php bin/phpunit tests/App/Portfolio/ # Run Portfolio tests
```

### Composer
```bash
composer require <package>           # Add package (Symfony Flex recipes auto-apply)
composer update                      # Update dependencies
composer dump-autoload               # Regenerate autoload files
```

## Configuration

### Key Files
- `config/services.yaml` - Service container with autowiring for `App\`
- `config/packages/doctrine.yaml` - MySQL DBAL configuration
- `.env` - Database URL: `mysql://root:password@127.0.0.1:3306/finizens`

### Environment
- Development: `APP_ENV=dev` in `.env`
- Test: `APP_ENV=test` in `.env.test` with `finizens_test` database

## Documentation

- `docs/ARCHITECTURE.md` - DDD/Hexagonal architecture overview
- `docs/DEVELOPMENT.md` - Code standards and naming conventions
- `docs/PLAN_BASE_STRUCTURE.md` - Base structure implementation plan (completed)
- `docs/PLAN_CREATE_PORTFOLIO.md` - Portfolio feature implementation plan (next)
