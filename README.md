# Finizens - FullStack Challenge

Symfony 8.0 DDD/Hexagonal Architecture project for investment portfolio and order management.

## Installation

```bash
composer install
```

## Docker MySQL

```bash
# Start
docker run -d --name finizens-mysql -p 3306:3306 -e MYSQL_ROOT_PASSWORD=password -e MYSQL_DATABASE=finizens mysql:8.0

# Stop
docker stop finizens-mysql && docker rm finizens-mysql
```

## Database

```bash
# Create database
php bin/console doctrine:database:create

# Create test database
php bin/console doctrine:database:create --env=test

# Run migrations
php bin/console doctrine:migrations:migrate
php bin/console doctrine:migrations:migrate --env=test
```

## Run

```bash
php -S localhost:8000 -t public/
```

## Test

```bash
php bin/phpunit
```
