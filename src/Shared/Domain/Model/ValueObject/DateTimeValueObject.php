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
