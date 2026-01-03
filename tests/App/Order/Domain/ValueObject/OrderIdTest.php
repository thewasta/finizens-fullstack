<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\ValueObject;

use App\App\Order\Domain\ValueObject\OrderId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class OrderIdTest extends UnitTestCase
{
    public function testValidOrderId(): void
    {
        $orderId = OrderId::from(1);

        $this->assertSame(1, $orderId->value());
    }
}
