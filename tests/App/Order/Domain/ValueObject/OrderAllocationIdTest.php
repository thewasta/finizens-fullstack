<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\ValueObject;

use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class OrderAllocationIdTest extends UnitTestCase
{
    public function testValidOrderAllocationId(): void
    {
        $allocationId = OrderAllocationId::from(1);

        $this->assertSame(1, $allocationId->value());
    }
}
