<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Entrypoint\Http;

use App\Tests\Shared\Infrastructure\TestCase\FunctionalTestCase;

final class OrderControllerTest extends FunctionalTestCase
{
    private function getOrderIdForTest(string $testName, int $index = 0): int
    {
        $hash = crc32($testName . $index . microtime(true) . random_int(1, 1000000));
        return 10000 + ($hash % 90000);
    }

    public function testCreateBuyOrderWithValidDataReturns201(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 1,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'buy'
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateBuyOrderWithNewAllocationReturns201(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/2',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 2,
                'allocation' => 3,
                'shares' => 5,
                'type' => 'buy'
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateOrderWithUnknownPortfolioReturns404(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 999,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'buy'
            ])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testPutMethodReturns405(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('PUT', '/api/orders');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testPatchMethodReturns405(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('PATCH', '/api/orders');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testDeleteMethodReturns405(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('DELETE', '/api/orders');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testInvalidJsonReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'invalid json'
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testMissingRequiredFieldReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/3',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 3,
                'allocation' => 1,
                'shares' => 3
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testInvalidTypeValueReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/4',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 4,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'invalid'
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testZeroSharesReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/5',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 5,
                'allocation' => 1,
                'shares' => 0,
                'type' => 'buy'
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testNegativeSharesReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PUT',
            '/api/portfolios/6',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 10],
                ]
            ])
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $this->getOrderIdForTest(__METHOD__),
                'portfolio' => 6,
                'allocation' => 1,
                'shares' => -3,
                'type' => 'buy'
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }
}
