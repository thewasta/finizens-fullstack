<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\ValueObject;

use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use InvalidArgumentException;

final class AllocationIdTest extends UnitTestCase
{
    public function testValidAllocationId(): void
    {
        $id = AllocationId::from(1);

        $this->assertSame(1, $id->value());
    }

    public function testZeroAllocationIdThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AllocationId::from(0);
    }

    public function testNegativeAllocationIdThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AllocationId::from(-1);
    }
}
