<?php
declare(strict_types=1);

namespace App\App\Order\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\StringValueObject;

final class OrderStatus extends StringValueObject
{
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';
    public const CANCELED = 'canceled';

    public static function from(string $value): static
    {
        if (!in_array($value, [self::PENDING, self::COMPLETED, self::CANCELED], true)) {
            throw new \InvalidArgumentException('Invalid order status');
        }
        return parent::from($value);
    }

    public static function pending(): self
    {
        return self::from(self::PENDING);
    }

    public static function completed(): self
    {
        return self::from(self::COMPLETED);
    }

    public static function canceled(): self
    {
        return self::from(self::CANCELED);
    }

    public function isPending(): bool
    {
        return $this->value() === self::PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->value() === self::COMPLETED;
    }

    public function isCanceled(): bool
    {
        return $this->value() === self::CANCELED;
    }
}
