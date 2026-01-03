# Finizens - FullStack Challenge

Symfony 8.0 DDD/Hexagonal Architecture project for investment portfolio and order management.

## Installation

```bash
composer install
```

## Quick Start

```bash
make init
```

This will start MySQL, create databases (dev & test), run migrations, seed data, and start the server.

### Manual Setup

```bash
# Start MySQL
make up

# Create databases
php bin/console doctrine:database:create
php bin/console doctrine:database:create --env=test

# Run migrations
php bin/console doctrine:migrations:migrate
php bin/console doctrine:migrations:migrate --env=test

# Seed database
php bin/console app:seed

# Start server
php -S localhost:8000 -t public/
```

### Stop MySQL

```bash
make down
```

## Application URL

Frontend: http://localhost:8000/portfolio

## Test

```bash
php bin/phpunit
```
