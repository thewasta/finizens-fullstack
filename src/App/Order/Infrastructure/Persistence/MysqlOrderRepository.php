<?php
declare(strict_types=1);

namespace App\App\Order\Infrastructure\Persistence;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderStatus;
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
        $existing = $this->connection->fetchOne(
            'SELECT id FROM ' . self::TABLE . ' WHERE id = ?',
            [$order->id()->value()]
        );

        if ($existing !== false) {
            $this->connection->update(
                self::TABLE,
                [
                    'status' => $order->status()->value(),
                ],
                ['id' => $order->id()->value()]
            );
        } else {
            $this->connection->insert(
                self::TABLE,
                [
                    'id' => $order->id()->value(),
                    'portfolio_id' => $order->portfolioId()->value(),
                    'allocation_id' => $order->allocationId()->value(),
                    'shares' => $order->shares()->value(),
                    'type' => $order->type()->value(),
                    'status' => $order->status()->value(),
                ]
            );
        }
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

        return Order::reconstitute(
            OrderId::from($data['id']),
            OrderType::from($data['type']),
            OrderShares::from($data['shares']),
            OrderAllocationId::from($data['allocation_id']),
            PortfolioId::from($data['portfolio_id']),
            OrderStatus::from($data['status'])
        );
    }

    public function findAll(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE . ' ORDER BY id ASC'
        );

        $orders = [];
        foreach ($rows as $data) {
            $orders[] = Order::reconstitute(
                OrderId::from($data['id']),
                OrderType::from($data['type']),
                OrderShares::from($data['shares']),
                OrderAllocationId::from($data['allocation_id']),
                PortfolioId::from($data['portfolio_id']),
                OrderStatus::from($data['status'])
            );
        }

        return $orders;
    }

    /**
     * @return Order[]
     */
    public function findByStatus(OrderStatus $status): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::TABLE . ' WHERE status = ? ORDER BY id ASC',
            [$status->value()]
        );

        $orders = [];
        foreach ($rows as $data) {
            $orders[] = Order::reconstitute(
                OrderId::from($data['id']),
                OrderType::from($data['type']),
                OrderShares::from($data['shares']),
                OrderAllocationId::from($data['allocation_id']),
                PortfolioId::from($data['portfolio_id']),
                OrderStatus::from($data['status'])
            );
        }

        return $orders;
    }
}
