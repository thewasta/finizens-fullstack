<?php
declare(strict_types=1);

namespace App\App\Portfolio\Entrypoint\Http\Payload;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;

final class PortfolioResponse
{
    private function __construct(
        private int $id,
        private array $allocations
    ) {}

    public static function fromDomain(Portfolio $portfolio): self
    {
        return new self(
            id: $portfolio->id()->value(),
            allocations: array_map(
                fn(Allocation $allocation) => [
                    'id' => $allocation->id()->value(),
                    'shares' => $allocation->shares()->value(),
                ],
                $portfolio->allocations()
            )
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'allocations' => $this->allocations,
        ];
    }
}
