<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\Service\OrderCompleter;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;

final class OrderCompleterTest extends UnitTestCase
{
    private OrderRepository|MockObject $orderRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orderRepository = $this->createMock(OrderRepository::class);
    }

    public function testCompletesExistingOrder(): void
    {
        $orderId = OrderId::from(1);
        $order = Order::create(
            $orderId,
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $this->orderRepository
            ->expects($this->once())
            ->method('findById')
            ->with($orderId)
            ->willReturn($order);

        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Order $o) => $o->status()->isCompleted()));

        $completer = new OrderCompleter($this->orderRepository);
        $completer->execute($orderId);

        $this->assertTrue($order->status()->isCompleted());
    }

    public function testThrowsExceptionWhenOrderNotFound(): void
    {
        $orderId = OrderId::from(404);

        $this->orderRepository
            ->expects($this->once())
            ->method('findById')
            ->with($orderId)
            ->willReturn(null);

        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Order not found');

        $completer = new OrderCompleter($this->orderRepository);
        $completer->execute($orderId);
    }
}
