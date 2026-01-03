<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\ValueObject;

use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use InvalidArgumentException;

final class AllocationSharesTest extends UnitTestCase
{
    public function testValidAllocationShares(): void
    {
        $shares = AllocationShares::from(10);

        $this->assertSame(10, $shares->value());
    }

    public function testZeroAllocationSharesIsValid(): void
    {
        $shares = AllocationShares::from(0);

        $this->assertSame(0, $shares->value());
    }

    public function testNegativeAllocationSharesThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AllocationShares::from(-1);
    }
}
