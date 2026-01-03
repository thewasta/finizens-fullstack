<?php
declare(strict_types=1);

namespace App\App\Order\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\IntValueObject;

final class OrderShares extends IntValueObject
{
    public static function from(int $value): static
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException('Order shares must be greater than 0');
        }

        return parent::from($value);
    }
}
