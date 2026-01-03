# Abstract Value Objects

Value Objects base que contienen la lógica común para reutilizar en todos los proyectos.

## Propósito

Evitar repetir lógica común en cada Value Object: método `value()`, validaciones, comparaciones, serialización, etc.

## Ubicación

`src/Shared/Domain/Model/ValueObject/`

## VOs disponibles

### IntValueObject

Para valores enteros con comparaciones.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

abstract class IntValueObject implements ValueObject
{
    final private function __construct(private readonly int $value)
    {
    }

    public static function from(int $value): static
    {
        return new static($value);
    }

    public function isBiggerThan(IntValueObject $other): bool
    {
        return $this->value > $other->value;
    }

    public function __toString(): string
    {
        return (string)$this->value;
    }

    public function value(): int
    {
        return $this->value;
    }

    public function jsonSerialize(): int
    {
        return $this->value;
    }
}
```

**Uso:**
```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\IntValueObject;

final readonly class BookingSeats extends IntValueObject
{
    protected function validate(int $value): void
    {
        if ($value < 1 || $value > 10) {
            throw new \InvalidArgumentException('Seats must be between 1 and 10');
        }
    }
}

// Uso:
$seats = BookingSeats::from(4);
echo $seats->value();  // 4
```

### StringValueObject

Para cadenas de texto con longitud y validaciones.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

abstract class StringValueObject implements ValueObject
{
    final private function __construct(private readonly string $value)
    {
    }

    public static function from(string $value): static
    {
        return new static($value);
    }

    public function equals(StringValueObject $other): bool
    {
        return $this->value === $other->value;
    }

    public function isEmpty(): bool
    {
        return $this->value === '';
    }

    public function length(): int
    {
        return mb_strlen($this->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
```

### UuidValueObject

Para identificadores UUID con validación de formato.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

abstract class UuidValueObject implements ValueObject
{
    final private function __construct(private readonly string $value)
    {
        $this->assertIsValidUuid($value);
    }

    public static function from(string $value): static
    {
        return new static($value);
    }

    public static function generate(): static
    {
        return new static(self::createUuid());
    }

    private function assertIsValidUuid(string $value): void
    {
        if (!uuid_is_valid($value)) {
            throw new \InvalidArgumentException('Invalid UUID format');
        }
    }

    private static function createUuid(): string
    {
        return uuid_create(UUID_TYPE_RANDOM);
    }

    public function equals(UuidValueObject $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
```

**Uso:**
```php
<?php

declare(strict_types=1);

namespace App\App\Client\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\UuidValueObject;

final readonly class ClientId extends UuidValueObject
{
}

// Uso:
$clientId = ClientId::generate();
echo $clientId->value();  // "550e8400-e29b-41d4-a716-446655440000"
```

### DateTimeValueObject

Para fechas y horas con inmutabilidad.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

use DateTimeImmutable;

abstract class DateTimeValueObject implements ValueObject
{
    final private function __construct(private readonly DateTimeImmutable $value)
    {
    }

    public static function from(DateTimeImmutable $value): static
    {
        return new static($value);
    }

    public static function fromString(string $datetime, string $format = 'Y-m-d H:i:s'): static
    {
        return new static(DateTimeImmutable::createFromFormat($format, $datetime));
    }

    public static function now(): static
    {
        return new static(new DateTimeImmutable());
    }

    public function isAfter(DateTimeValueObject $other): bool
    {
        return $this->value > $other->value;
    }

    public function isBefore(DateTimeValueObject $other): bool
    {
        return $this->value < $other->value;
    }

    public function format(string $format): string
    {
        return $this->value->format($format);
    }

    public function __toString(): string
    {
        return $this->format('Y-m-d H:i:s');
    }

    public function value(): DateTimeImmutable
    {
        return $this->value;
    }
}
```

### DateTimeRangeValueObject

Para rangos de fechas (inicio y fin).

```php
<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model\ValueObject;

abstract class DateTimeRangeValueObject implements ValueObject
{
    final private function __construct(
        private readonly DateTimeValueObject $start,
        private readonly DateTimeValueObject $end
    ) {
        $this->assertStartIsBeforeEnd();
    }

    public static function from(DateTimeValueObject $start, DateTimeValueObject $end): static
    {
        return new static($start, $end);
    }

    private function assertStartIsBeforeEnd(): void
    {
        if ($this->start->isAfter($this->end)) {
            throw new \InvalidArgumentException('Start date must be before end date');
        }
    }

    public function duration(): \DateInterval
    {
        return $this->start->value()->diff($this->end->value());
    }

    public function contains(DateTimeValueObject $date): bool
    {
        return !$date->isBefore($this->start) && !$date->isAfter($this->end);
    }

    public function start(): DateTimeValueObject
    {
        return $this->start;
    }

    public function end(): DateTimeValueObject
    {
        return $this->end;
    }
}
```

## Crear un VO concreto

Extiende el VO abstracto correspondiente:

```php
<?php

declare(strict_types=1);

namespace App\App\Booking\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\StringValueObject;

final readonly class BookingStatus extends StringValueObject
{
    private const PENDING = 'pending';
    private const CONFIRMED = 'confirmed';
    private const CANCELLED = 'cancelled';

    public static function pending(): self
    {
        return self::from(self::PENDING);
    }

    public static function confirmed(): self
    {
        return self::from(self::CONFIRMED);
    }

    public static function cancelled(): self
    {
        return self::from(self::CANCELLED);
    }

    public function isPending(): bool
    {
        return $this->value() === self::PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->value() === self::CONFIRMED;
    }
}
```
