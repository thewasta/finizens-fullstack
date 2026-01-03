<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class PortfolioTest extends UnitTestCase
{
    public function testCreatePortfolio(): void
    {
        $portfolioId = PortfolioId::from(1);
        $allocations = [
            Allocation::create(
                AllocationId::from(1),
                AllocationShares::from(3)
            ),
            Allocation::create(
                AllocationId::from(2),
                AllocationShares::from(4)
            ),
        ];

        $portfolio = Portfolio::create($portfolioId, $allocations);

        $this->assertSame($portfolioId, $portfolio->id());
        $this->assertCount(2, $portfolio->allocations());
    }

    public function testUpdateAllocations(): void
    {
        $portfolio = Portfolio::create(
            PortfolioId::from(1),
            [
                Allocation::create(AllocationId::from(1), AllocationShares::from(3))
            ]
        );

        $newAllocations = [
            Allocation::create(AllocationId::from(2), AllocationShares::from(5))
        ];

        $portfolio->updateAllocations($newAllocations);

        $this->assertCount(1, $portfolio->allocations());
        $this->assertSame(2, $portfolio->allocations()[0]->id()->value());
    }

    public function testDecreaseAllocationSharesReducesTargetAllocation(): void
    {
        $portfolio = Portfolio::create(
            PortfolioId::from(1),
            [
                Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
                Allocation::create(AllocationId::from(2), AllocationShares::from(5)),
            ]
        );

        $portfolio->decreaseAllocationShares(
            AllocationId::from(1),
            AllocationShares::from(3)
        );

        $this->assertSame(7, $portfolio->allocations()[0]->shares()->value());
        $this->assertSame(5, $portfolio->allocations()[1]->shares()->value());
    }

    public function testDecreaseAllocationSharesThrowsExceptionWhenAllocationNotFound(): void
    {
        $portfolio = Portfolio::create(
            PortfolioId::from(1),
            [
                Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            ]
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Allocation not found in portfolio');

        $portfolio->decreaseAllocationShares(
            AllocationId::from(999),
            AllocationShares::from(3)
        );
    }
}
