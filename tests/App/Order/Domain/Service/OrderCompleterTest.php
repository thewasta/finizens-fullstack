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
use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;

final class OrderCompleterTest extends UnitTestCase
{
    private OrderRepository|MockObject $orderRepository;
    private PortfolioRepository|MockObject $portfolioRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orderRepository = $this->createMock(OrderRepository::class);
        $this->portfolioRepository = $this->createMock(PortfolioRepository::class);
    }

    public function testCompletesExistingBuyOrder(): void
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

        $this->portfolioRepository
            ->expects($this->never())
            ->method('findById');

        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Order $o) => $o->status()->isCompleted()));

        $completer = new OrderCompleter($this->orderRepository, $this->portfolioRepository);
        $completer->execute($orderId);

        $this->assertTrue($order->status()->isCompleted());
    }

    public function testCompletesExistingSellOrderAndUpdatesPortfolio(): void
    {
        $orderId = OrderId::from(1);
        $order = Order::create(
            $orderId,
            OrderType::sell(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $portfolio = Portfolio::create(
            PortfolioId::from(1),
            [
                Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            ]
        );

        $this->orderRepository
            ->expects($this->once())
            ->method('findById')
            ->with($orderId)
            ->willReturn($order);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($order->portfolioId())
            ->willReturn($portfolio);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Portfolio $p) => $p->allocations()[0]->shares()->value() === 7));

        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Order $o) => $o->status()->isCompleted()));

        $completer = new OrderCompleter($this->orderRepository, $this->portfolioRepository);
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

        $this->portfolioRepository
            ->expects($this->never())
            ->method('findById');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Order not found');

        $completer = new OrderCompleter($this->orderRepository, $this->portfolioRepository);
        $completer->execute($orderId);
    }

    public function testThrowsExceptionWhenPortfolioNotFoundForSellOrder(): void
    {
        $orderId = OrderId::from(1);
        $order = Order::create(
            $orderId,
            OrderType::sell(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            PortfolioId::from(1)
        );

        $this->orderRepository
            ->expects($this->once())
            ->method('findById')
            ->with($orderId)
            ->willReturn($order);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($order->portfolioId())
            ->willReturn(null);

        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Portfolio not found');

        $completer = new OrderCompleter($this->orderRepository, $this->portfolioRepository);
        $completer->execute($orderId);
    }
}
