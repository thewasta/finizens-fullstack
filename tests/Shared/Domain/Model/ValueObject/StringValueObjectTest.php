<?php
declare(strict_types=1);

namespace App\Tests\Shared\Domain\Model\ValueObject;

use App\Shared\Domain\Model\ValueObject\StringValueObject;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class StringValueObjectTest extends UnitTestCase
{
    public function testFromCreatesValueObject(): void
    {
        $vo = TestStringValueObject::from('test');

        $this->assertSame('test', $vo->value());
    }

    public function testEquals(): void
    {
        $vo1 = TestStringValueObject::from('test');
        $vo2 = TestStringValueObject::from('test');
        $vo3 = TestStringValueObject::from('other');

        $this->assertTrue($vo1->equals($vo2));
        $this->assertFalse($vo1->equals($vo3));
    }

    public function testIsEmpty(): void
    {
        $empty = TestStringValueObject::from('');
        $nonEmpty = TestStringValueObject::from('test');

        $this->assertTrue($empty->isEmpty());
        $this->assertFalse($nonEmpty->isEmpty());
    }

    public function testLength(): void
    {
        $vo = TestStringValueObject::from('test');

        $this->assertSame(4, $vo->length());
    }

    public function testToString(): void
    {
        $vo = TestStringValueObject::from('test');

        $this->assertSame('test', (string)$vo);
    }
}

final class TestStringValueObject extends StringValueObject
{
}
