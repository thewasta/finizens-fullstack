# Service Patterns

Patrones para servicios cumpliendo SRP (Single Responsibility Principle).

## Regla de oro

**Un servicio = ÚNICO método público `execute()`**

Si necesitas más de un método público, incumples SRP → crea otro servicio.

## Nomenclatura

El nombre DEBE terminar en verbo que indique la acción:

- `Finder` - Buscar/consultar
- `Retriever` - Obtener un recurso
- `Creator` - Crear entidad
- `Updater` - Actualizar entidad
- `Deleter` - Eliminar entidad
- `Synchronizer` - Sincronizar datos
- `Validator` - Validar
- `Processor` - Procesar

## Determinar la capa del servicio

| Pregunta | Capa correcta |
|----------|---------------|
| ¿Modifica/actualiza el negocio? | `Domain/Service/` |
| ¿Solo coordina/consulta sin modificar? | `Application/Service/` |
| ¿Es operación técnica (BD, API)? | `Infrastructure/` |

## Servicios de Dominio

Modifican el estado del negocio.

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Domain\Service;

use App\App\Booking\Domain\Model\Booking;
use App\App\Booking\Domain\Repository\BookingRepository;
use App\App\Booking\Domain\ValueObject\BookingId;
use App\App\Booking\Domain\ValueObject\BookingStatus;

final readonly class BookingConfirmer
{
    public function __construct(
        private BookingRepository $bookingRepository
    ) {}

    public function execute(BookingId $bookingId): void
    {
        $booking = $this->bookingRepository->findById($bookingId);

        if ($booking === null) {
            throw new \RuntimeException('Booking not found');
        }

        $booking->confirm();
        $this->bookingRepository->save($booking);
    }
}
```

**Indicador de servicio de dominio:** Llama a métodos que modifican la entidad (`$booking->confirm()`).

## Servicios de Aplicación

Coordenan sin modificar el negocio directamente.

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Application\Service;

use App\App\Booking\Domain\Model\Booking;
use App\App\Booking\Domain\Repository\BookingRepository;
use App\App\Booking\Domain\Service\BookingConfirmer;
use App\App\Booking\Domain\Service\BookingNotifier;
use App\App\Booking\Domain\ValueObject\BookingId;

final readonly class BookingConfirmationOrchestrator
{
    public function __construct(
        private BookingConfirmer $bookingConfirmer,
        private BookingNotifier $bookingNotifier,
        private BookingRepository $bookingRepository
    ) {}

    public function execute(BookingId $bookingId): void
    {
        // Coordina servicios de dominio
        $this->bookingConfirmer->execute($bookingId);

        $booking = $this->bookingRepository->findById($bookingId);
        $this->bookingNotifier->execute($booking);
    }
}
```

**Indicador de servicio de aplicación:** Orquesta otros servicios, no modifica directamente.

## Servicios de Infraestructura

Operaciones técnicas.

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Infrastructure\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final readonly class EmailSender
{
    public function __construct(
        private MailerInterface $mailer
    ) {}

    public function execute(string $to, string $subject, string $body): void
    {
        $email = (new Email())
            ->from('noreply@app.com')
            ->to($to)
            ->subject($subject)
            ->text($body);

        $this->mailer->send($email);
    }
}
```

## Ejemplos por tipo de acción

### Finder (Consulta)

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Application\Service;

use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;

final readonly class ClientFinder
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function execute(ClientId $clientId): ?Client
    {
        return $this->clientRepository->findById($clientId);
    }
}
```

### Creator (Creación)

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Domain\Service;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;
use App\App\Client\Domain\ValueObject\ClientName;

final readonly class ClientCreator
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function execute(ClientId $id, ClientName $name): void
    {
        $client = Client::create($id, $name);
        $this->clientRepository->save($client);
    }
}
```

### Updater (Actualización)

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Domain\Service;

use App\App\Client\Domain\Model\Client;
use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;
use App\App\Client\Domain\ValueObject\ClientName;

final readonly class ClientNameUpdater
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function execute(ClientId $clientId, ClientName $newName): void
    {
        $client = $this->clientRepository->findById($clientId);

        if ($client === null) {
            throw new \RuntimeException('Client not found');
        }

        $client->updateName($newName);
        $this->clientRepository->save($client);
    }
}
```

### Deleter (Eliminación)

```php
<?php

declare(strict_types=1);

namespace App\App\Client\Domain\Service;

use App\App\Client\Domain\Repository\ClientRepository;
use App\App\Client\Domain\ValueObject\ClientId;

final readonly class ClientDeleter
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function execute(ClientId $clientId): void
    {
        $this->clientRepository->delete($clientId);
    }
}
```

## Servicios con métodos privados

Los métodos privados están permitidos para organizar la lógica interna:

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Domain\Service;

use App\App\Booking\Domain\Model\Booking;
use App\App\Booking\Domain\Repository\BookingRepository;
use App\App\Booking\Domain\ValueObject\BookingId;

final readonly class BookingCanceller
{
    public function __construct(
        private BookingRepository $bookingRepository
    ) {}

    public function execute(BookingId $bookingId): void
    {
        $booking = $this->findBookingOrThrow($bookingId);
        $this->validateCancellation($booking);
        $booking->cancel();
        $this->bookingRepository->save($booking);
    }

    private function findBookingOrThrow(BookingId $bookingId): Booking
    {
        $booking = $this->bookingRepository->findById($bookingId);

        if ($booking === null) {
            throw new \RuntimeException('Booking not found');
        }

        return $booking;
    }

    private function validateCancellation(Booking $booking): void
    {
        if ($booking->isPast()) {
            throw new \RuntimeException('Cannot cancel past bookings');
        }
    }
}
```

## ¿Cuándo crear un nuevo servicio?

| Servicio actual tiene... | ¿Nuevo servicio? |
|-------------------------|------------------|
| `execute()` y `executeAlternative()` | Sí → `Alternative{ServiceName}` |
| `execute()` y `validate()` | Sí → `{ServiceName}Validator` |
| `execute()` y `executeForX()` y `executeForY()` | Sí → `{X}{ServiceName}`, `{Y}{ServiceName}` |
| `execute()` con 5+ parámetros | Sí → Crear VO o DTO con los parámetros |

**Recuerda:** Si el nombre del servicio no describe claramente qué hace el `execute()`, probablemente necesites separarlo.
