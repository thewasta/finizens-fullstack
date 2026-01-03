<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Entrypoint\Http;

use App\Tests\Shared\Infrastructure\TestCase\FunctionalTestCase;

final class PortfolioControllerTest extends FunctionalTestCase
{
    private function createClientWithoutDebug()
    {
        return static::createClient(['debug' => false]);
    }

    private function assertResponseIsEmpty(): void
    {
        $this->assertEmpty($this->getClient()->getResponse()->getContent());
    }

    public function testCreatePortfolioWithValidDataReturns200(): void
    {
        $client = $this->createClientWithoutDebug();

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

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetPortfolioReturns200(): void
    {
        $client = $this->createClientWithoutDebug();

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

        $client->request('GET', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(200);
        $this->assertJson($client->getResponse()->getContent());
        $this->assertJsonStringEqualsJsonString(
            json_encode([
                'id' => 1,
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2, 'shares' => 4],
                ]
            ]),
            $client->getResponse()->getContent()
        );
    }

    public function testGetNonExistentPortfolioReturns404(): void
    {
        $client = $this->createClientWithoutDebug();
        $client->request('GET', '/api/portfolios/999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testCreatePortfolioWithMissingSharesReturns400(): void
    {
        $client = $this->createClientWithoutDebug();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testPatchMethodReturns405(): void
    {
        $client = $this->createClientWithoutDebug();
        $client->request('PATCH', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testPostMethodReturns405(): void
    {
        $client = $this->createClientWithoutDebug();
        $client->request('POST', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testDeleteMethodReturns405(): void
    {
        $client = $this->createClientWithoutDebug();
        $client->request('DELETE', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testInvalidJsonReturns400(): void
    {
        $client = $this->createClientWithoutDebug();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'invalid json'
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testNegativePortfolioIdReturns400(): void
    {
        $client = $this->createClientWithoutDebug();

        $client->request(
            'PUT',
            '/api/portfolios/-1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testNegativeAllocationIdReturns400(): void
    {
        $client = $this->createClientWithoutDebug();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => -1, 'shares' => 3],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testNegativeSharesReturns400(): void
    {
        $client = $this->createClientWithoutDebug();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => -3],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }
}
