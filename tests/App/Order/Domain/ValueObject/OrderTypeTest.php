<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\ValueObject;

use App\App\Order\Domain\ValueObject\OrderType;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use InvalidArgumentException;

final class OrderTypeTest extends UnitTestCase
{
    public function testValidBuyOrderType(): void
    {
        $orderType = OrderType::from('buy');

        $this->assertSame('buy', $orderType->value());
        $this->assertTrue($orderType->isBuy());
        $this->assertFalse($orderType->isSell());
    }

    public function testValidSellOrderType(): void
    {
        $orderType = OrderType::from('sell');

        $this->assertSame('sell', $orderType->value());
        $this->assertTrue($orderType->isSell());
        $this->assertFalse($orderType->isBuy());
    }

    public function testBuyFactoryMethod(): void
    {
        $orderType = OrderType::buy();

        $this->assertSame('buy', $orderType->value());
        $this->assertTrue($orderType->isBuy());
    }

    public function testSellFactoryMethod(): void
    {
        $orderType = OrderType::sell();

        $this->assertSame('sell', $orderType->value());
        $this->assertTrue($orderType->isSell());
    }

    public function testInvalidOrderTypeThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OrderType::from('invalid');
    }
}
