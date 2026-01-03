<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\Service;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final readonly class PortfolioCreator
{
    public function __construct(
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(
        PortfolioId $portfolioId,
        /** @param array<array{id: int, shares: int}> $allocationsInput */
        array $allocationsInput
    ): void {
        $allocations = $this->createAllocations($allocationsInput);

        $portfolio = $this->portfolioRepository->findById($portfolioId);

        if ($portfolio === null) {
            $portfolio = Portfolio::create($portfolioId, $allocations);
        } else {
            $portfolio->updateAllocations($allocations);
        }

        $this->portfolioRepository->save($portfolio);
    }

    /** @param array<array{id: int, shares: int}> $allocationsInput
     * @return Allocation[]
     */
    private function createAllocations(array $allocationsInput): array
    {
        return array_map(
            fn($allocation) => Allocation::create(
                AllocationId::from($allocation['id']),
                AllocationShares::from($allocation['shares'])
            ),
            $allocationsInput
        );
    }
}
