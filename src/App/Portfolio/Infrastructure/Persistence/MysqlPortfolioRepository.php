<?php
declare(strict_types=1);

namespace App\App\Portfolio\Infrastructure\Persistence;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use Doctrine\DBAL\Connection;

final readonly class MysqlPortfolioRepository implements PortfolioRepository
{
    private const PORTFOLIO_TABLE = 'portfolios';
    private const ALLOCATIONS_TABLE = 'portfolio_allocations';

    public function __construct(
        private Connection $connection
    ) {}

    public function save(Portfolio $portfolio): void
    {
        $this->connection->transactional(function () use ($portfolio) {
            $this->savePortfolio($portfolio);
            $this->saveAllocations($portfolio);
        });
    }

    public function findById(PortfolioId $id): ?Portfolio
    {
        $portfolioData = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::PORTFOLIO_TABLE . ' WHERE id = ?',
            [$id->value()]
        );

        if ($portfolioData === false) {
            return null;
        }

        $allocationsData = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::ALLOCATIONS_TABLE . ' WHERE portfolio_id = ?',
            [$id->value()]
        );

        $allocations = array_map(
            fn($data) => Allocation::create(
                AllocationId::from($data['allocation_id']),
                AllocationShares::from($data['shares'])
            ),
            $allocationsData
        );

        return Portfolio::create($id, $allocations);
    }

    private function savePortfolio(Portfolio $portfolio): void
    {
        $exists = $this->connection->fetchOne(
            'SELECT 1 FROM ' . self::PORTFOLIO_TABLE . ' WHERE id = ?',
            [$portfolio->id()->value()]
        );

        if ($exists === false) {
            $this->connection->insert(
                self::PORTFOLIO_TABLE,
                ['id' => $portfolio->id()->value()]
            );
        }
    }

    /** @param Allocation[] $allocations */
    private function saveAllocations(Portfolio $portfolio): void
    {
        $this->connection->delete(
            self::ALLOCATIONS_TABLE,
            ['portfolio_id' => $portfolio->id()->value()]
        );

        foreach ($portfolio->allocations() as $allocation) {
            $this->connection->insert(
                self::ALLOCATIONS_TABLE,
                [
                    'portfolio_id' => $portfolio->id()->value(),
                    'allocation_id' => $allocation->id()->value(),
                    'shares' => $allocation->shares()->value(),
                ]
            );
        }
    }
}
