<?php
declare(strict_types=1);

namespace App\App\Order\Domain\Repository;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\ValueObject\OrderStatus;
use App\App\Order\Domain\ValueObject\OrderId;

interface OrderRepository
{
    public function save(Order $order): void;
    public function findById(OrderId $id): ?Order;

    /**
     * @return Order[]
     */
    public function findAll(): array;

    /**
     * @return Order[]
     */
    public function findByStatus(OrderStatus $status): array;
}
