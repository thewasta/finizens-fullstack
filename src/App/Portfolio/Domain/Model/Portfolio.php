<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final class Portfolio
{
    private function __construct(
        private readonly PortfolioId $id,
        private array $allocations
    ) {}

    public static function create(PortfolioId $id, array $allocations): self
    {
        return new self($id, $allocations);
    }

    public function id(): PortfolioId
    {
        return $this->id;
    }

    public function allocations(): array
    {
        return $this->allocations;
    }

    public function updateAllocations(array $allocations): void
    {
        $this->allocations = $allocations;
    }
}
