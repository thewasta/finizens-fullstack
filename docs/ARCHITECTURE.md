# Architecture

## Overview

This project follows **Domain-Driven Design (DDD)** and **Hexagonal Architecture** (Ports and Adapters) patterns using Symfony 8.0.

## Architectural Patterns

### DDD / Hexagonal Architecture

The project is organized around **Bounded Contexts** - each representing a specific business domain with clear boundaries.

```
src/
└── App/
    ├── Portfolio/          # Portfolio Bounded Context
    │   ├── Application/    # Application Services (coordination only)
    │   ├── Domain/         # Business logic, entities, VOs, repository interfaces
    │   ├── Infrastructure/ # Technical implementations (MySQL repositories)
    │   └── Entrypoint/     # Controllers, CLI commands
    │
    └── Order/              # Order Bounded Context
        └── [same structure]
```

### Layer Responsibilities

| Layer | Purpose |
|-------|---------|
| **Application/** | Services that coordinate but don't modify business logic |
| **Domain/** | Core business logic, entities, value objects, repository interfaces |
| **Infrastructure/** | Technical implementations (MySQL, Redis, external APIs) |
| **Entrypoint/** | Controllers, CLI commands (elevated for discoverability) |

### Shared Layer

The `src/Shared/` directory contains **only abstractions** - base Value Objects, base controllers, etc.

**Important:** Each Bounded Context has its own entities. There are NO shared entities between contexts.

## Key Patterns

### Value Objects

All Value Objects extend from abstract base classes in `src/Shared/Domain/Model/ValueObject/`:

- `IntValueObject` - Integer values (IDs, quantities)
- `StringValueObject` - String values (names, codes, status)
- `UuidValueObject` - UUID identifiers
- `DateTimeValueObject` - Timestamps
- `DateTimeRangeValueObject` - Date ranges

See the `symfony-ddd-hexagonal` skill for detailed Value Object patterns.

### Entities

- Private constructor
- Single factory method: `create()`
- Only Value Objects as parameters (no primitives)
- Maximum 7 parameters in `create()`

### Services

- End with verb: `Creator`, `Finder`, `Updater`, `Deleter`
- Single public method: `execute()`
- Domain Services (modify business logic) → `Domain/Service/`
- Application Services (coordination only) → `Application/Service/`

### Repositories

- Interface: `{Entity}Repository.php` in `Domain/Repository/`
- Implementation: `{Technology}{Entity}Repository.php` in `Infrastructure/Persistence/`

Example: `PortfolioRepository` interface, `MysqlPortfolioRepository` implementation

## References

For detailed coding conventions, see the `symfony-ddd-hexagonal` project skill.
