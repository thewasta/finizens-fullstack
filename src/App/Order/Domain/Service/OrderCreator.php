<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use RuntimeException;

final readonly class OrderCreator
{
    public function __construct(
        private OrderRepository $orderRepository,
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): void {
        $portfolio = $this->portfolioRepository->findById($portfolioId);

        if ($portfolio === null) {
            throw new RuntimeException('Portfolio not found');
        }

        if ($type->isSell()) {
            $this->validateSellOrder($portfolio, $allocationId, $shares);
        }

        $order = Order::create($id, $type, $shares, $allocationId, $portfolioId);

        $this->orderRepository->save($order);
    }

    private function validateSellOrder(
        Portfolio $portfolio,
        OrderAllocationId $allocationId,
        OrderShares $shares
    ): void {
        $allocation = $this->findAllocation($portfolio, $allocationId);

        if ($allocation === null) {
            throw new RuntimeException('Allocation not found');
        }

        if ($shares->value() > $allocation->shares()->value()) {
            throw new RuntimeException('Insufficient allocation shares');
        }
    }

    /**
     * @return Allocation|null
     */
    private function findAllocation(
        Portfolio $portfolio,
        OrderAllocationId $allocationId
    ): ?Allocation {
        foreach ($portfolio->allocations() as $allocation) {
            if ($allocation->id()->value() === $allocationId->value()) {
                return $allocation;
            }
        }

        return null;
    }
}
