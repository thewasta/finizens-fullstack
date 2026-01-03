<?php
declare(strict_types=1);

namespace App\Tests\App\Order\Entrypoint\Http;

use App\Tests\Shared\Infrastructure\TestCase\FunctionalTestCase;

final class CompleteOrderEndpointTest extends FunctionalTestCase
{
    private function getOrderIdForTest(string $testName): int
    {
        $hash = crc32($testName . microtime(true) . random_int(1, 1000000));
        return 10000 + ($hash % 90000);
    }

    public function testCompleteOrderReturns200(): void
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
                'id' => $orderId,
                'portfolio' => 1,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'buy'
            ])
        );

        $client->request(
            'PATCH',
            "/api/orders/{$orderId}",
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'status' => 'completed'
            ])
        );

        $this->assertResponseStatusCodeSame(200);
    }

    public function testUnknownOrderReturns404(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request(
            'PATCH',
            '/api/orders/404',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'status' => 'completed'
            ])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testInvalidPayloadReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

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
                'id' => $orderId,
                'portfolio' => 2,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'buy'
            ])
        );

        $client->request(
            'PATCH',
            "/api/orders/{$orderId}",
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'status' => 'invalid'
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testEmptyPayloadReturns400(): void
    {
        $client = static::createClient(['debug' => false]);

        $orderId = $this->getOrderIdForTest(__METHOD__);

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
                'id' => $orderId,
                'portfolio' => 3,
                'allocation' => 1,
                'shares' => 3,
                'type' => 'buy'
            ])
        );

        $client->request(
            'PATCH',
            "/api/orders/{$orderId}",
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testDeleteMethodReturns405(): void
    {
        $client = static::createClient(['debug' => false]);

        $client->request('DELETE', '/api/orders/1');

        $this->assertResponseStatusCodeSame(405);
    }
}
