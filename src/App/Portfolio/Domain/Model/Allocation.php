<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;

final class Allocation
{
    private function __construct(
        private readonly AllocationId $id,
        private readonly AllocationShares $shares
    ) {}

    public static function create(AllocationId $id, AllocationShares $shares): self
    {
        return new self($id, $shares);
    }

    public function id(): AllocationId
    {
        return $this->id;
    }

    public function shares(): AllocationShares
    {
        return $this->shares;
    }

    public function decreaseShares(AllocationShares $sharesToDecrease): self
    {
        $newSharesValue = $this->shares->value() - $sharesToDecrease->value();

        if ($newSharesValue < 0) {
            throw new \InvalidArgumentException('Cannot decrease shares below zero');
        }

        return new self($this->id, AllocationShares::from($newSharesValue));
    }
}
