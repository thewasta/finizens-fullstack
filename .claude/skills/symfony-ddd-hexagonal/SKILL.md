---
name: symfony-ddd-hexagonal
description: Apply SOLID, DDD, and Hexagonal Architecture conventions in PHP Symfony projects. Use when organizing bounded contexts (Macro-Bounded > Bounded > Domain), creating services with single execute() method, implementing entities with factory methods, structuring repositories, or working with value objects following strict typing.
---

# Symfony DDD & Hexagonal Architecture

Convenciones específicas para implementar arquitectura limpia en Symfony 8+ siguiendo DDD, SOLID y Arquitectura Hexagonal.

## Estructura de carpetas

### Identificación por contexto (NO usar carpetas genéricas)

**Incorrecto:**
```
src/
├── Domain/
├── Application/
├── Infrastructure/
```

**Correcto:**
```
src/
└── App/
    └── Conversation/          # Bounded Context
        ├── Domain/
        ├── Application/
        ├── Infrastructure/
        └── Entrypoint/
```

La estructura debe reflejar: **Macro-Bounded Context → Bounded Context → Dominio → SubDominio**

## Capas principales

```
src/App/{BoundedContext}/
├── Application/              # Servicios de aplicación (no modifican negocio)
├── Domain/                   # Lógica de negocio y modelos
│   ├── ValueObject/         # Value Objects
│   ├── Client.php           # Entidades (directamente en Domain)
│   └── Service/             # Servicios de dominio (modifican negocio)
├── Infrastructure/          # Implementaciones técnicas
│   └── Persistence/
│       └── MysqlClientRepository.php
└── Entrypoint/              # Puntos de entrada (nivel elevado para descubribilidad)
    ├── Http/
    │   └── UserController.php
    ├── Console/
    │   └── SynchronizeBookingCliCommand.php
    ├── Worker/
    └── Subscriber/
```

**Nota:** `Entrypoint` conceptualmente pertenece a Infrastructure, pero se eleva al mismo nivel para facilitar encontrar el punto de entrada.

## Servicios (SRP - Single Responsibility)

### Convenciones de servicios

1. **Nombre debe terminar en verbo:** `Finder`, `Retriever`, `Creator`, `Updater`, `Deleter`, etc.
2. **Único método público:** `execute()`
3. **Si necesita más de un método público** → incumple SRP, crear nuevo servicio
4. **Métodos privados permitidos** para lógica interna

### Capa del servicio

| Tipo de servicio | Modifica negocio | Capa correcta |
|------------------|------------------|---------------|
| Crea/actualiza entidad | Sí | `Domain/Service/` |
| Consulta/coordina | No | `Application/Service/` |
| Acceso técnico | No | `Infrastructure/` |

**Ejemplo:**
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Application\Service;

use App\App\Conversation\Domain\Model\Client;
use App\App\Conversation\Domain\Repository\ClientRepository;
use App\App\Conversation\Domain\ValueObject\ClientId;

final readonly class ClientCreator
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function execute(ClientId $clientId): void
    {
        $client = Client::create($clientId);
        $this->clientRepository->save($client);
    }
}
```

## Value Objects

### Ubicación
`src/App/{BoundedContext}/Domain/ValueObject/{Name}.php`

### Abstract Value Objects disponibles

Estos VOs base contienen la lógica común (`from()`, `value()`, etc.):

- `IntValueObject`
- `StringValueObject`
- `UuidValueObject`
- `DateTimeValueObject`
- `DateTimeRangeValueObject`

Reference: See references/value-objects/ for complete implementations

### Ejemplo de VO concreto

```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\UuidValueObject;

final class ClientId extends UuidValueObject
{
}
```

El `ClientId` hereda `from()` para creación y `value()` para lectura.

## Entidades / Modelos

### Ubicación
Directamente en: `src/App/{BoundedContext}/Domain/{Entity}.php`

### Convenciones OBLIGATORIAS

1. **Constructor privado**
2. **ÚNICO factory method:** `public static function create()`
3. **NUNCA** factory methods técnicos como `fromMysql()`, `fromArray()`
4. **Solo recibir Value Objects**, NUNCA primitivos
5. **Máximo 7 parámetros** en `create()` → usar Agregados o VOs compuestos
6. **NO usar anotaciones de ORM** en entidades de dominio

**Incorrecto:**
```php
// ❌ Anotaciones ORM en dominio
#[Entity]
#[Table(name: 'clients')]
final class Client
{
    #[Id]
    #[Column(type: 'integer')]
    private int $id;
}

// ❌ Constructor público con primitivos
public function __construct(private readonly int $clientId) {}

// ❌ Factory methods técnicos
public static function fromMysql(array $result): self {}
```

**Correcto:**
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain;

use App\App\Conversation\Domain\ValueObject\ClientId;
use App\App\Conversation\Domain\ValueObject\ClientName;

final class Client
{
    private function __construct(
        private readonly ClientId $id,
        private readonly ClientName $name
    ) {}

    public static function create(ClientId $id, ClientName $name): self
    {
        return new self($id, $name);
    }

    public function id(): ClientId
    {
        return $this->id;
    }

    public function name(): ClientName
    {
        return $this->name;
    }
}
```

### Mapeo ORM externo

Las anotaciones/configuración de Doctrine deben estar en archivos XML/YAML separados:

```xml
<!-- config/doctrine/Client.orm.xml -->
<doctrine-mapping>
    <entity name="App\App\Conversation\Domain\Client" table="clients">
        <id name="id" type="string" length="36">
            <generator strategy="NONE"/>
        </id>
        <field name="name" type="string" length="255"/>
    </entity>
</doctrine-mapping>
```

## PHPDoc para arrays tipados

Cuando trabajas con arrays que contienen estructuras complejas, **SIEMPRE** documenta con PHPDoc:

**Incorrecto:**
```php
private function createAllocations(array $allocationsInput): array
{
    return array_map(
        fn($allocation) => Allocation::create(
            AllocationId::from($allocation['id']),
            AllocationShares::from($allocation['shares'])
        ),
        $allocationsInput
    );
}
```

**Correcto:**
```php
/**
 * @param array<array{id: int, shares: int}> $allocationsInput
 * @return Allocation[]
 */
private function createAllocations(array $allocationsInput): array
{
    return array_map(
        fn($allocation) => Allocation::create(
            AllocationId::from($allocation['id']),
            AllocationShares::from($allocation['shares'])
        ),
        $allocationsInput
    );
}
```

### Formato PHPDoc estándar

```php
/**
 * @param Type[] $items                              // Array de objetos
 * @param array<string, int> $map                    // Array asociativo
 * @param array{id: int, name: string} $data        // Array con estructura
 * @param array<array{id: int, name: string}> $list // Array de estructuras
 * @return Type[]
 */
```

## Repositorios

### Naming de contratos (puertos)
`[Entity]Repository.php`

**Ejemplo:** `ClientRepository.php`
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain\Repository;

use App\App\Conversation\Domain\Client;
use App\App\Conversation\Domain\ValueObject\ClientId;

interface ClientRepository
{
    public function save(Client $client): void;
    public function findById(ClientId $id): ?Client;
    
    /**
     * @return Client[]
     */
    public function findAll(): array;
}
```

### Naming de implementaciones
`[Technology][Entity]Repository.php`

**Ejemplo:** `MysqlClientRepository.php`
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Infrastructure\Persistence;

use App\App\Conversation\Domain\Client;
use App\App\Conversation\Domain\Repository\ClientRepository;
use App\App\Conversation\Domain\ValueObject\ClientId;
use Doctrine\DBAL\Connection;

final readonly class MysqlClientRepository implements ClientRepository
{
    public function __construct(private Connection $connection) {}

    public function save(Client $client): void
    {
        // Implementación
    }

    public function findById(ClientId $id): ?Client
    {
        // Implementación
    }

    /**
     * @return Client[]
     */
    public function findAll(): array
    {
        // Implementación
    }
}
```

## Shared

### Propósito
Abstracción entre el framework y la aplicación.

### Uso CORRECTO
```php
<?php

declare(strict_types=1);

namespace App\Shared\Entrypoint\Http;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;

abstract class BaseController extends AbstractController
{
    protected function response(mixed $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getRequestBody(): array
    {
        return json_decode(
            $this->getRequest()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
```

### Uso INCORRECTO
**NO incluir entidades en Shared**, incluso si se usan en múltiples contextos.

```php
// ❌ INCORRECTO - No hacer esto:
namespace App\Shared\Domain;

class Client { }  // Cada contexto tiene sus propios requerimientos
```

Cada Bounded Context debe tener su propia entidad `Client` con sus propiedades y métodos específicos.

## Referencias

Reference: See references/value-objects/ for abstract Value Object implementations

## Checklist al crear código

- [ ] `declare(strict_types=1)` en todos los archivos
- [ ] Servicio termina en verbo y tiene único `execute()`
- [ ] Modelo con constructor privado y único `create()`
- [ ] Solo Value Objects como parámetros, no primitivos
- [ ] Máximo 7 parámetros en `create()`
- [ ] NO anotaciones ORM en entidades de dominio
- [ ] PHPDoc para arrays con estructuras complejas
- [ ] Repository interface: `[Entity]Repository.php`
- [ ] Repository impl: `[Technology][Entity]Repository.php`
- [ ] Estructura: `App/{BoundedContext}/{Layer}/`
- [ ] Shared sin entidades