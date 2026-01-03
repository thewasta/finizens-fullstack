<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\ValueObject;

use App\App\Order\Domain\ValueObject\OrderShares;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use InvalidArgumentException;

final class OrderSharesTest extends UnitTestCase
{
    public function testValidOrderShares(): void
    {
        $shares = OrderShares::from(10);

        $this->assertSame(10, $shares->value());
    }

    public function testZeroOrderSharesThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OrderShares::from(0);
    }

    public function testNegativeOrderSharesThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OrderShares::from(-1);
    }
}
