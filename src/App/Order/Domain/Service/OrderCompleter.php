<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;

final readonly class OrderCompleter
{
    public function __construct(
        private OrderRepository $orderRepository,
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(OrderId $id): void
    {
        $order = $this->orderRepository->findById($id);

        if ($order === null) {
            throw new \RuntimeException('Order not found');
        }

        if ($order->type()->isSell()) {
            $portfolio = $this->portfolioRepository->findById($order->portfolioId());

            if ($portfolio === null) {
                throw new \RuntimeException('Portfolio not found');
            }

            $portfolio->decreaseAllocationShares(
                AllocationId::from($order->allocationId()->value()),
                AllocationShares::from($order->shares()->value())
            );

            $this->portfolioRepository->save($portfolio);
        }

        $order->complete();
        $this->orderRepository->save($order);
    }
}
