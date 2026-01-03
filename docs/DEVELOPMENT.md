# Development Guidelines

## Code Standards

### Strict Types

All PHP files MUST have `declare(strict_types=1);` at the top:

```php
<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain;
```

### Value Objects vs Primitives

**Always use Value Objects** instead of primitives in domain logic:

**Incorrect:**
```php
public function __construct(private int $portfolioId) {}
```

**Correct:**
```php
public function __construct(private PortfolioId $portfolioId) {}
```

### Factory Methods

**Entities:**
- Private constructor
- Single `create()` factory method
- No technical factories like `fromArray()`, `fromMysql()`

**Services:**
- End with verb: `Creator`, `Finder`, `Updater`
- Single `execute()` method

**Repositories:**
- Interface: `{Entity}Repository.php`
- Implementation: `{Technology}{Entity}Repository.php`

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
php bin/console debug:container      # List services
```

### Testing

```bash
php bin/phpunit                      # Run all tests
php bin/phpunit --testsuite=Shared   # Run specific suite
php bin/phpunit --filter=testName    # Run specific test
```

### Composer

```bash
composer require <package>           # Add package (Symfony Flex auto-configure)
composer update                      # Update dependencies
composer dump-autoload               # Regenerate autoload files
```

## Directory Creation

When adding new Bounded Contexts:

```bash
mkdir -p src/App/{Context}/{Application/Service,Domain/{ValueObject,Model,Repository,Service},Infrastructure/Persistence,Entrypoint/Http}
mkdir -p tests/App/{Context}/{Domain,Infrastructure,Entrypoint/Http}
```

## Naming Conventions

| Type | Pattern | Example |
|------|---------|---------|
| Entity | `Name.php` | `Portfolio.php` |
| Value Object | `Name.php` | `PortfolioId.php` |
| Repository (interface) | `{Entity}Repository.php` | `PortfolioRepository.php` |
| Repository (impl) | `{Technology}{Entity}Repository.php` | `MysqlPortfolioRepository.php` |
| Service | `Action+Verb.php` | `PortfolioCreator.php` |
| Controller | `{Entity}Controller.php` | `PortfolioController.php` |
| Request DTO | `{Action}Request.php` | `CreatePortfolioRequest.php` |

## Running the Application

1. Start MySQL service
2. Configure `.env` with database credentials
3. Run migrations (if applicable)
4. Start server: `php bin/console server:run`
5. Access at `http://localhost:8000`
