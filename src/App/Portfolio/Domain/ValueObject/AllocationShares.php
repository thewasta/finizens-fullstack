<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\IntValueObject;

final class AllocationShares extends IntValueObject
{
    public static function from(int $value): static
    {
        if ($value < 0) {
            throw new \InvalidArgumentException('Allocation shares cannot be negative');
        }

        return parent::from($value);
    }
}
