<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderId;

final readonly class OrderCompleter
{
    public function __construct(
        private OrderRepository $orderRepository
    ) {}

    public function execute(OrderId $id): void
    {
        $order = $this->orderRepository->findById($id);

        if ($order === null) {
            throw new \RuntimeException('Order not found');
        }

        $order->complete();
        $this->orderRepository->save($order);
    }
}
