<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Entrypoint\Http;

use App\Tests\Shared\Infrastructure\TestCase\FunctionalTestCase;

final class SellOrderEndpointTest extends FunctionalTestCase
{
    private function getOrderIdForTest(string $testName): int
    {
        $hash = crc32($testName . microtime(true) . random_int(1, 1000000));
        return 10000 + ($hash % 90000);
    }

    public function testSellValidAllocationReturns200(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2, 'shares' => 4],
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
                'id' => $orderId,
                'portfolio' => 1,
                'allocation' => 1,
                'shares' => 2,
                'type' => 'sell'
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testSellUnknownAllocationReturns404(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2, 'shares' => 4],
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
                'id' => $orderId,
                'portfolio' => 1,
                'allocation' => 101,
                'shares' => 2,
                'type' => 'sell'
            ])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testSellExceededAllocationReturns500(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2, 'shares' => 4],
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
                'id' => $orderId,
                'portfolio' => 1,
                'allocation' => 1,
                'shares' => 5,
                'type' => 'sell'
            ])
        );

        $this->assertResponseStatusCodeSame(500);
    }

    public function testSellUnknownPortfolioReturns404(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'id' => $orderId,
                'portfolio' => 101,
                'allocation' => 1,
                'shares' => 2,
                'type' => 'sell'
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

    public function testInvalidPayloadReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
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
                'id' => $orderId
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }
}
