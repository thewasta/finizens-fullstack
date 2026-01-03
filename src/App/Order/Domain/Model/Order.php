<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Model;

use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final class Order
{
    private function __construct(
        private readonly OrderId $id,
        private readonly OrderType $type,
        private readonly OrderShares $shares,
        private readonly OrderAllocationId $allocationId,
        private readonly PortfolioId $portfolioId
    ) {}

    public static function create(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): self {
        return new self($id, $type, $shares, $allocationId, $portfolioId);
    }

    public function id(): OrderId
    {
        return $this->id;
    }

    public function type(): OrderType
    {
        return $this->type;
    }

    public function shares(): OrderShares
    {
        return $this->shares;
    }

    public function allocationId(): OrderAllocationId
    {
        return $this->allocationId;
    }

    public function portfolioId(): PortfolioId
    {
        return $this->portfolioId;
    }
}
