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
