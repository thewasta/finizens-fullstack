<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class AllocationTest extends UnitTestCase
{
    public function testCreateAllocation(): void
    {
        $id = AllocationId::from(1);
        $shares = AllocationShares::from(5);

        $allocation = Allocation::create($id, $shares);

        $this->assertSame($id, $allocation->id());
        $this->assertSame($shares, $allocation->shares());
    }

    public function testDecreaseSharesReturnsNewAllocationWithDecreasedValue(): void
    {
        $id = AllocationId::from(1);
        $shares = AllocationShares::from(10);
        $allocation = Allocation::create($id, $shares);

        $decreasedAllocation = $allocation->decreaseShares(AllocationShares::from(3));

        $this->assertSame($id, $decreasedAllocation->id());
        $this->assertSame(7, $decreasedAllocation->shares()->value());
    }

    public function testDecreaseSharesThrowsExceptionWhenResultIsNegative(): void
    {
        $id = AllocationId::from(1);
        $shares = AllocationShares::from(5);
        $allocation = Allocation::create($id, $shares);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot decrease shares below zero');

        $allocation->decreaseShares(AllocationShares::from(10));
    }

    public function testDecreaseSharesToZeroReturnsZeroAllocation(): void
    {
        $id = AllocationId::from(1);
        $shares = AllocationShares::from(5);
        $allocation = Allocation::create($id, $shares);

        $decreasedAllocation = $allocation->decreaseShares(AllocationShares::from(5));

        $this->assertSame(0, $decreasedAllocation->shares()->value());
    }
}
