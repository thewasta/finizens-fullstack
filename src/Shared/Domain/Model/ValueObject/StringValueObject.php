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
