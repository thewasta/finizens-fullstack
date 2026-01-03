<?php
declare(strict_types=1);

namespace App\App\Portfolio\Application\Service;

use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final readonly class PortfolioFinder
{
    public function __construct(
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(PortfolioId $id): ?Portfolio
    {
        return $this->portfolioRepository->findById($id);
    }
}
