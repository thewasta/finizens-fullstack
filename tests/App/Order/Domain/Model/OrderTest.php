<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\Model;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderStatus;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class OrderTest extends UnitTestCase
{
    public function testCreateOrder(): void
    {
        $order = Order::create(
            OrderId::from(1),
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $this->assertSame(1, $order->id()->value());
        $this->assertSame('buy', $order->type()->value());
        $this->assertSame(3, $order->shares()->value());
        $this->assertSame(1, $order->allocationId()->value());
        $this->assertSame(1, $order->portfolioId()->value());
        $this->assertTrue($order->type()->isBuy());
    }

    public function testCreateSellOrder(): void
    {
        $order = Order::create(
            OrderId::from(2),
            OrderType::sell(),
            OrderShares::from(5),
            OrderAllocationId::from(2),
            PortfolioId::from(1)
        );

        $this->assertSame(2, $order->id()->value());
        $this->assertSame('sell', $order->type()->value());
        $this->assertTrue($order->type()->isSell());
    }

    public function testCreatedOrderHasPendingStatus(): void
    {
        $order = Order::create(
            OrderId::from(1),
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $this->assertTrue($order->status()->isPending());
        $this->assertSame('pending', $order->status()->value());
    }

    public function testCompleteChangesStatusToCompleted(): void
    {
        $order = Order::create(
            OrderId::from(1),
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $this->assertTrue($order->status()->isPending());

        $order->complete();

        $this->assertTrue($order->status()->isCompleted());
        $this->assertSame('completed', $order->status()->value());
    }
}
