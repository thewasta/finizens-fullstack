<?php
declare(strict_types=1);

namespace App\App\Order\Application\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\ValueObject\OrderStatus;
use App\App\Order\Domain\Repository\OrderRepository;

final readonly class OrderFinder
{
    public function __construct(
        private OrderRepository $orderRepository
    ) {}

    /**
     * @return Order[]
     */
    public function execute(): array
    {
        return $this->orderRepository->findByStatus(OrderStatus::pending());
    }
}
