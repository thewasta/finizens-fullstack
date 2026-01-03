<?php
declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\TestCase;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class FunctionalTestCase extends WebTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        if (static::$booted) {
            $container = static::getContainer();
            /** @var Connection $connection */
            $connection = $container->get('doctrine.dbal.default_connection');

            try {
                $connection->executeStatement('DELETE FROM orders');
                $connection->executeStatement('DELETE FROM portfolio_allocations');
                $connection->executeStatement('DELETE FROM portfolios');
            } catch (\Exception $e) {
            }
        }
    }
}
