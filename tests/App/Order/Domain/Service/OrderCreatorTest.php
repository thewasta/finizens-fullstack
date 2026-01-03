<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\Service;

use App\App\Order\Domain\Model\Order;
use App\App\Order\Domain\Repository\OrderRepository;
use App\App\Order\Domain\Service\OrderCreator;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;

final class OrderCreatorTest extends UnitTestCase
{
    private OrderRepository|MockObject $orderRepository;
    private PortfolioRepository|MockObject $portfolioRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orderRepository = $this->createMock(OrderRepository::class);
        $this->portfolioRepository = $this->createMock(PortfolioRepository::class);
    }

    public function testCreatesBuyOrderWhenPortfolioExists(): void
    {
        $portfolioId = PortfolioId::from(1);
        $portfolio = Portfolio::create($portfolioId, [
            Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            Allocation::create(AllocationId::from(2), AllocationShares::from(5))
        ]);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($portfolioId)
            ->willReturn($portfolio);

        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Order $o) => $o->type()->isBuy()));

        $creator = new OrderCreator($this->orderRepository, $this->portfolioRepository);
        $creator->execute(
            OrderId::from(1),
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            $portfolioId
        );
    }

    public function testThrowsExceptionWhenPortfolioNotFound(): void
    {
        $portfolioId = PortfolioId::from(999);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($portfolioId)
            ->willReturn(null);

        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Portfolio not found');

        $creator = new OrderCreator($this->orderRepository, $this->portfolioRepository);
        $creator->execute(
            OrderId::from(1),
            OrderType::buy(),
            OrderShares::from(3),
            OrderAllocationId::from(1),
            $portfolioId
        );
    }

    public function testCreatesSellOrderWhenAllocationExistsAndSharesAreSufficient(): void
    {
        $portfolioId = PortfolioId::from(1);
        $portfolio = Portfolio::create($portfolioId, [
            Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            Allocation::create(AllocationId::from(2), AllocationShares::from(5))
        ]);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($portfolioId)
            ->willReturn($portfolio);

        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(fn(Order $o) => $o->type()->isSell()));

        $creator = new OrderCreator($this->orderRepository, $this->portfolioRepository);
        $creator->execute(
            OrderId::from(1),
            OrderType::sell(),
            OrderShares::from(5),
            OrderAllocationId::from(1),
            $portfolioId
        );
    }

    public function testThrowsExceptionWhenSellAllocationNotFound(): void
    {
        $portfolioId = PortfolioId::from(1);
        $portfolio = Portfolio::create($portfolioId, [
            Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            Allocation::create(AllocationId::from(2), AllocationShares::from(5))
        ]);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($portfolioId)
            ->willReturn($portfolio);

        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Allocation not found');

        $creator = new OrderCreator($this->orderRepository, $this->portfolioRepository);
        $creator->execute(
            OrderId::from(1),
            OrderType::sell(),
            OrderShares::from(5),
            OrderAllocationId::from(999),
            $portfolioId
        );
    }

    public function testThrowsExceptionWhenSellSharesExceedAllocation(): void
    {
        $portfolioId = PortfolioId::from(1);
        $portfolio = Portfolio::create($portfolioId, [
            Allocation::create(AllocationId::from(1), AllocationShares::from(3)),
            Allocation::create(AllocationId::from(2), AllocationShares::from(5))
        ]);

        $this->portfolioRepository
            ->expects($this->once())
            ->method('findById')
            ->with($portfolioId)
            ->willReturn($portfolio);

        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient allocation shares');

        $creator = new OrderCreator($this->orderRepository, $this->portfolioRepository);
        $creator->execute(
            OrderId::from(1),
            OrderType::sell(),
            OrderShares::from(5),
            OrderAllocationId::from(1),
            $portfolioId
        );
    }
}
