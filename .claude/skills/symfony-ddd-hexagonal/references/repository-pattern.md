# Repository Pattern

Implementación del patrón Repository en Symfony con separación de contrato (puerto) e implementación.

## Ubicación

- **Contrato (interfaz):** `src/App/{BoundedContext}/Domain/Repository/`
- **Implementación:** `src/App/{BoundedContext}/Infrastructure/Persistence/`

## Nomenclatura

### Contrato (puerto)
`{Entity}Repository.php`

**Ejemplo:** `ClientRepository.php`

### Implementación
`{Technology}{Entity}Repository.php`

**Ejemplo:** `MysqlClientRepository.php`, `RedisClientRepository.php`

## Estructura completa

```
src/App/Client/
├── Domain/
│   ├── Model/
│   │   └── Client.php
│   ├── Repository/
│   │   └── ClientRepository.php        ← Contrato
│   └── ValueObject/
│       └── ClientId.php
└── Infrastructure/
    └── Persistence/
        ├── MysqlClientRepository.php   ← Implementación MySQL
        └── RedisClientRepository.php   ← Implementación Redis (opcional)
```

## Contrato (Interface)

Define el contrato en el dominio, sin dependencias de infraestructura.

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Domain\Repository;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\ValueObject\ClientId;

interface ClientRepository
{
    public function save(Client $client): void;
    public function findById(ClientId $id): ?Client;
    public function delete(ClientId $id): void;
    public function findAll(): array;
}
```

**Reglas:**
- Siempre en `Domain\Repository`
- Tipos estrictos con Value Objects
- Retorna `?Entity` para consultas individuales
- Retorna `array` para listados

## Implementación con Doctrine DBAL

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Infrastructure\Persistence;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;
use App\App\Client\Domain\ValueObject\ClientName;
use Doctrine\DBAL\Connection;

final readonly class MysqlClientRepository implements ClientRepository
{
    private const TABLE = 'clients';

    public function __construct(
        private Connection $connection
    ) {}

    public function save(Client $client): void
    {
        $this->connection->insert(
            self::TABLE,
            [
                'id' => $client->id()->value(),
                'name' => $client->name()->value(),
                'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ]
        );
    }

    public function findById(ClientId $id): ?Client
    {
        $result = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ?',
            [$id->value()]
        );

        if ($result === false) {
            return null;
        }

        return Client::create(
            ClientId::from($result['id']),
            ClientName::from($result['name'])
        );
    }

    public function delete(ClientId $id): void
    {
        $this->connection->delete(
            self::TABLE,
            ['id' => $id->value()]
        );
    }

    public function findAll(): array
    {
        $results = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE
        );

        return array_map(
            fn($result) => Client::create(
                ClientId::from($result['id']),
                ClientName::from($result['name'])
            ),
            $results
        );
    }
}
```

## Implementación con Doctrine ORM

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Infrastructure\Persistence;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;
use Doctrine\ORM\EntityRepository;

final readonly class DoctrineClientRepository extends EntityRepository implements ClientRepository
{
    public function save(Client $client): void
    {
        $this->getEntityManager()->persist($client);
        $this->getEntityManager()->flush();
    }

    public function findById(ClientId $id): ?Client
    {
        return $this->find($id->value());
    }

    public function delete(ClientId $id): void
    {
        $client = $this->findById($id);

        if ($client !== null) {
            $this->getEntityManager()->remove($client);
            $this->getEntityManager()->flush();
        }
    }

    public function findAll(): array
    {
        return $this->findAll();
    }
}
```

## Configuración en services.yaml

```yaml
# config/services.yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\App\Client\Domain\Repository\ClientRepository:
        alias: App\App\Client\Infrastructure\Persistence\MysqlClientRepository
```

## Repositorio con criterios de búsqueda

Para consultas complejas, añade métodos específicos:

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Domain\Repository;

use App\App\Booking\Domain\Model\Booking;
use App\App\Booking\Domain\ValueObject\BookingId;
use App\App\Booking\Domain\ValueObject\BookingStatus;
use App\App\Client\Domain\ValueObject\ClientId;
use DateTimeImmutable;

interface BookingRepository
{
    public function save(Booking $booking): void;
    public function findById(BookingId $id): ?Booking;

    // Métodos específicos de consulta
    public function findByClient(ClientId $clientId): array;
    public function findByStatus(BookingStatus $status): array;
    public function findBetweenDates(DateTimeImmutable $start, DateTimeImmutable $end): array;
    public function findPendingBefore(DateTimeImmutable $date): array;
}
```

## Testing con repositorio en memoria

Para testing, crea un implementación en memoria:

```php
<?php

declare(strict_types=1);

namespace App\Tests\App\Client\Infrastructure\Persistence;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;

final class InMemoryClientRepository implements ClientRepository
{
    private array $clients = [];

    public function save(Client $client): void
    {
        $this->clients[$client->id()->value()] = $client;
    }

    public function findById(ClientId $id): ?Client
    {
        return $this->clients[$id->value()] ?? null;
    }

    public function delete(ClientId $id): void
    {
        unset($this->clients[$id->value()]);
    }

    public function findAll(): array
    {
        return array_values($this->clients);
    }

    // Método auxiliar para tests
    public function count(): int
    {
        return count($this->clients);
    }
}
```

## Errores comunes

| Incorrecto | Por qué | Correcto |
|------------|---------|----------|
| `fromMysql()` en implementación | Lógica de hidratación expuesta | Usar método privado en repository |
| Retornar `array` sin tipo | Pierdes type safety | Retornar array de entidades específicas |
| Constructor público en entidad | Permite creación sin VO | Constructor privado + `create()` |
| `ClientRepository` en Infrastructure | El contrato es de dominio | Interface en Domain, impl en Infrastructure |
