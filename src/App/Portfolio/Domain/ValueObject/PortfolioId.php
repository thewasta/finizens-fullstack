<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\ValueObject;

use App\Shared\Domain\Model\ValueObject\IntValueObject;

final class PortfolioId extends IntValueObject
{
    public static function from(int $value): static
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException('Portfolio ID must be positive');
        }

        return parent::from($value);
    }
}
