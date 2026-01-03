<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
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

        $order = Order::create($id, $type, $shares, $allocationId, $portfolioId);

        $this->orderRepository->save($order);
    }
}
