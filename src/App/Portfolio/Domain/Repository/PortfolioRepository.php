<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\Repository;

use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;

interface PortfolioRepository
{
    public function save(Portfolio $portfolio): void;
    public function findById(PortfolioId $id): ?Portfolio;
}
