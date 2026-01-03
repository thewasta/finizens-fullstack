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
