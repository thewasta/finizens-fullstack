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
`src/App/{BoundedContext}/Domain/ValueObject/{Name}ValueObject.php`

### Abstract Value Objects disponibles

Estos VOs base contienen la lógica común (`from()`, `value()`, etc.):

- `IntValueObject`
- `StringValueObject`
- `UuidValueObject`
- `DateTimeValueObject`
- `DateTimeRangeValueObject`

Ver [abstract value objects](references/abstract-value-objects.md) para referencia completa.

### Ejemplo de VO concreto

```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\UuidValueObject;

final readonly class ClientId extends UuidValueObject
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
5. **Máximo 7 parámetros** en `create()` → usar Agregados o VOs

**Incorrecto:**
```php
public function __construct(private readonly int $clientId) {}
public static function fromMysql(array $result): self {}
```

**Correcto:**
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain;

use App\App\Conversation\Domain\ValueObject\ClientId;
use App\App\Conversation\Domain\ValueObject\ ClientName;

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
}
```

## Repositorios

### Naming de contratos (puertos)
`[Entity]Repository.php`

**Ejemplo:** `ClientRepository.php`
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Domain\Repository;

interface ClientRepository
{
    public function save(Client $client): void;
    public function findById(ClientId $id): ?Client;
}
```

### Naming de implementaciones
`[Technology][Entity]Repository.php`

**Ejemplo:** `MysqlClientRepository.php`
```php
<?php

declare(strict_types=1);

namespace App\App\Conversation\Infrastructure\Persistence;

use App\App\Conversation\Domain\Model\Client;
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

abstract class BaseController extends AbstractController
{
    protected function response(mixed $data, int $status = 200): JsonResponse
    {
        // Lógica compartida de respuestas
    }

    protected function getRequestBody(): array
    {
        // Lógica compartida de request body
    }
}
```

### Uso INCORRECTO
**NO incluir entidades en Shared**, incluso si se usan en múltiples contextos.

```php
// INCORRECTO - No hacer esto:
namespace App\Shared\Domain;

class Client { }  // ❌ Cada contexto tiene sus propios requerimientos
```

Cada Bounded Context debe tener su propia entidad `Client` con sus propiedades y métodos específicos.

## Referencias obligatorias

- [Abstract Value Objects](references/abstract-value-objects.md) - VOs base comunes
- [Service Patterns](references/service-patterns.md) - Patrones de servicios SRP
- [Repository Pattern](references/repository-pattern.md) - Contratos e implementaciones
- [Folder Structure](references/folder-structure.md) - Estructura detallada de carpetas

## Checklist al crear código

- [ ] `declare(strict_types=1)` en todos los archivos
- [ ] Servicio termina en verbo y tiene único `execute()`
- [ ] Modelo con constructor privado y único `create()`
- [ ] Solo Value Objects como parámetros, no primitivos
- [ ] Máximo 7 parámetros en `create()`
- [ ] Repository interface: `[Entity]Repository.php`
- [ ] Repository impl: `[Technology][Entity]Repository.php`
- [ ] Estructura: `App/{BoundedContext}/{Layer}/`
- [ ] Shared sin entidades
