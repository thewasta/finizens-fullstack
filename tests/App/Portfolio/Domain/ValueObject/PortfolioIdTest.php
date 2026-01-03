<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\ValueObject;

use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;
use InvalidArgumentException;

final class PortfolioIdTest extends UnitTestCase
{
    public function testValidPortfolioId(): void
    {
        $id = PortfolioId::from(1);

        $this->assertSame(1, $id->value());
    }

    public function testZeroPortfolioIdThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PortfolioId::from(0);
    }

    public function testNegativePortfolioIdThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PortfolioId::from(-1);
    }
}
