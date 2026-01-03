<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Domain\ValueObject;

use App\App\Order\Domain\ValueObject\OrderStatus;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class OrderStatusTest extends UnitTestCase
{
    public function testCreatesPendingStatus(): void
    {
        $status = OrderStatus::pending();

        $this->assertSame('pending', $status->value());
        $this->assertTrue($status->isPending());
        $this->assertFalse($status->isCompleted());
        $this->assertFalse($status->isCanceled());
    }

    public function testCreatesCompletedStatus(): void
    {
        $status = OrderStatus::completed();

        $this->assertSame('completed', $status->value());
        $this->assertFalse($status->isPending());
        $this->assertTrue($status->isCompleted());
        $this->assertFalse($status->isCanceled());
    }

    public function testCreatesCanceledStatus(): void
    {
        $status = OrderStatus::canceled();

        $this->assertSame('canceled', $status->value());
        $this->assertFalse($status->isPending());
        $this->assertFalse($status->isCompleted());
        $this->assertTrue($status->isCanceled());
    }

    public function testCreatesFromValidString(): void
    {
        $status = OrderStatus::from('pending');

        $this->assertSame('pending', $status->value());
        $this->assertTrue($status->isPending());
    }

    public function testThrowsExceptionForInvalidStatus(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid order status');

        OrderStatus::from('invalid');
    }
}
