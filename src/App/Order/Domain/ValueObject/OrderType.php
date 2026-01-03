<?php
declare(strict_types=1);

namespace App\App\Order\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\StringValueObject;

final class OrderType extends StringValueObject
{
    public const BUY = 'buy';
    public const SELL = 'sell';

    public static function from(string $value): static
    {
        if (!in_array($value, [self::BUY, self::SELL], true)) {
            throw new \InvalidArgumentException('Order type must be "buy" or "sell"');
        }

        return parent::from($value);
    }

    public static function buy(): self
    {
        return self::from(self::BUY);
    }

    public static function sell(): self
    {
        return self::from(self::SELL);
    }

    public function isBuy(): bool
    {
        return $this->value() === self::BUY;
    }

    public function isSell(): bool
    {
        return $this->value() === self::SELL;
    }
}
