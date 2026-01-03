# Folder Structure

Estructura detallada de carpetas siguiendo DDD con identificación clara de contextos.

## Regla fundamental

**NO usar carpetas genéricas como `src/Domain`, `src/Application`**

La estructura debe reflejar: **Macro-Bounded Context → Bounded Context → Dominio → SubDominio**

## Estructura completa ejemplo

```
src/
└── App/
    ├── Client/                          # Bounded Context
    │   ├── Application/
    │   │   └── Service/
    │   │       ├── ClientFinder.php
    │   │       └── ClientListRetriever.php
    │   ├── Domain/
    │   │   ├── Model/
    │   │   │   └── Client.php
    │   │   ├── Repository/
    │   │   │   └── ClientRepository.php
    │   │   ├── Service/
    │   │   │   ├── ClientCreator.php
    │   │   │   └── ClientNameUpdater.php
    │   │   └── ValueObject/
    │   │       ├── ClientId.php
    │   │       └── ClientName.php
    │   ├── Infrastructure/
    │   │   └── Persistence/
    │   │       └── MysqlClientRepository.php
    │   └── Entrypoint/
    │       ├── Http/
    │       │   ├── ClientController.php
    │       │   └── ClientRequest.php
    │       └── Console/
    │           └── SyncClientsCommand.php
    │
    ├── Booking/                         # Bounded Context
    │   ├── Application/
    │   ├── Domain/
    │   │   ├── Model/
    │   │   │   ├── Booking.php
    │   │   │   └── BookingLine.php
    │   │   ├── Repository/
    │   │   │   └── BookingRepository.php
    │   │   ├── Service/
    │   │   │   ├── BookingCreator.php
    │   │   │   ├── BookingConfirmer.php
    │   │   │   └── BookingCanceller.php
    │   │   └── ValueObject/
    │   │       ├── BookingId.php
    │   │       ├── BookingStatus.php
    │   │       └── BookingSeats.php
    │   ├── Infrastructure/
    │   │   ├── Persistence/
    │   │   │   └── MysqlBookingRepository.php
    │   │   └── Service/
    │   │       └── ExternalPaymentProcessor.php
    │   └── Entrypoint/
    │       ├── Http/
    │       │   └── BookingController.php
    │       └── Worker/
    │           └── ProcessBookingPaymentHandler.php
    │
    └── Shared/                          # Abstracciones framework
        ├── Domain/
        │   ├── Model/
        │   │   └── ValueObject/
        │   │       ├── ValueObject.php
        │   │       ├── IntValueObject.php
        │   │       ├── StringValueObject.php
        │   │       ├── UuidValueObject.php
        │   │       ├── DateTimeValueObject.php
        │   │       └── DateTimeRangeValueObject.php
        │   └── Repository/
        │       └── RepositoryInterface.php
        └── Entrypoint/
            └── Http/
                ├── BaseController.php
                └── ApiResponse.php
```

## Por qué esta estructura

### Identificación por contexto

Cada `Bounded Context` es un módulo independiente con su propio dominio.

**Incorrecto - Todo mezclado:**
```
src/
├── Domain/
│   ├── Client.php
│   ├── Booking.php
│   └── Invoice.php      # ❌ Difícil saber qué pertenece a qué
├── Application/
│   └── ...
```

**Correcto - Separado por contexto:**
```
src/App/
├── Client/             # ✅ Contexto de clientes
├── Booking/            # ✅ Contexto de reservas
└── Invoice/            # ✅ Contexto de facturas
```

### Entrypoint al mismo nivel

`Entrypoint` conceptualmente es parte de `Infrastructure`, pero se eleva para facilitar descubribilidad.

```
Booking/
├── Infrastructure/
│   └── Persistence/
├── Entrypoint/         # ✅ Fácil de encontrar
│   ├── Http/
│   ├── Console/
│   └── Worker/
```

## Carpetas por capa

### Application
Servicios que NO modifican el negocio (coordinación, consultas).

```
Application/
└── Service/
    ├── Finder.php          # Consultas
    ├── Retriever.php       # Obtener recursos
    └── Orchestrator.php    # Coordinar múltiples servicios
```

### Domain
Lógica de negocio pura.

```
Domain/
├── Model/              # Entidades
│   └── Entity.php
├── Repository/         # Contratos (interfaces)
│   └── EntityRepository.php
├── Service/            # Servicios que modifican negocio
│   ├── Creator.php
│   ├── Updater.php
│   └── Deleter.php
└── ValueObject/        # Value Objects
    ├── EntityId.php
    └── SomeValue.php
```

### Infrastructure
Implementaciones técnicas.

```
Infrastructure/
├── Persistence/        # Repositorios concretos
│   ├── MysqlEntityRepository.php
│   └── RedisEntityRepository.php
└── Service/            # Servicios técnicos
    └── ExternalApiConnector.php
```

### Entrypoint
Adaptadores de entrada.

```
Entrypoint/
├── Http/               # Controladores
│   └── EntityController.php
├── Console/            # Comandos CLI
│   └── ProcessCommand.php
├── Worker/             # Handlers de colas
│   └── MessageHandler.php
└── Subscriber/         # Event subscribers
    └── EventSubscriber.php
```

## Shared

Contiene abstracciones, NO entidades.

```
Shared/
├── Domain/
│   ├── Model/
│   │   └── ValueObject/     # VOs base
│   └── Repository/          # Interfaces base
└── Entrypoint/
    └── Http/
        └── BaseController.php
```

**NO incluir en Shared:**
- Entidades (aunque se usen en múltiples contextos)
- Servicios de negocio
- Lógica de dominio específica

## Macro-Bounded Context

Para proyectos grandes, agrupa bounded contexts relacionados:

```
src/App/
├── Sales/                      # Macro-Bounded Context
│   ├── Client/                 # Bounded Context
│   ├── Booking/
│   └── Payment/
└── Operations/                 # Macro-Bounded Context
    ├── Inventory/
    ├── Warehouse/
    └── Shipping/
```

## Autoloading en composer.json

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

Ejemplo de namespaces resultantes:

| Archivo | Namespace |
|---------|-----------|
| `src/App/Client/Domain/Model/Client.php` | `App\App\Client\Domain\Model\Client` |
| `src/App/Booking/Application/Service/BookingFinder.php` | `App\App\Booking\Application\Service\BookingFinder` |
| `src/Shared/Domain/Model/ValueObject/IntValueObject.php` | `App\Shared\Domain\Model\ValueObject\IntValueObject` |
