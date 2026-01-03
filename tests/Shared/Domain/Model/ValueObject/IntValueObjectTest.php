<?php
declare(strict_types=1);

namespace App\Tests\Shared\Domain\Model\ValueObject;

use App\Shared\Domain\Model\ValueObject\IntValueObject;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class IntValueObjectTest extends UnitTestCase
{
    public function testFromCreatesValueObject(): void
    {
        $vo = TestIntValueObject::from(42);

        $this->assertSame(42, $vo->value());
    }

    public function testIsBiggerThan(): void
    {
        $smaller = TestIntValueObject::from(5);
        $bigger = TestIntValueObject::from(10);

        $this->assertTrue($bigger->isBiggerThan($smaller));
        $this->assertFalse($smaller->isBiggerThan($bigger));
    }

    public function testToString(): void
    {
        $vo = TestIntValueObject::from(42);

        $this->assertSame('42', (string)$vo);
    }
}

final class TestIntValueObject extends IntValueObject
{
}
