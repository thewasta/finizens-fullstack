<?php
declare(strict_types=1);

namespace App\App\Order\Infrastructure\Persistence;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use Doctrine\DBAL\Connection;

final readonly class MysqlOrderRepository implements OrderRepository
{
    private const TABLE = 'orders';

    public function __construct(
        private Connection $connection
    ) {}

    public function save(Order $order): void
    {
        $this->connection->insert(
            self::TABLE,
            [
                'id' => $order->id()->value(),
                'portfolio_id' => $order->portfolioId()->value(),
                'allocation_id' => $order->allocationId()->value(),
                'shares' => $order->shares()->value(),
                'type' => $order->type()->value(),
                'status' => 'pending',
            ]
        );
    }

    public function findById(OrderId $id): ?Order
    {
        $data = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ?',
            [$id->value()]
        );

        if ($data === false) {
            return null;
        }

        return Order::create(
            OrderId::from($data['id']),
            OrderType::from($data['type']),
            OrderShares::from($data['shares']),
            OrderAllocationId::from($data['allocation_id']),
            PortfolioId::from($data['portfolio_id'])
        );
    }
}
