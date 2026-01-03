<?php
declare(strict_types=1);

namespace App\App\Portfolio\Entrypoint\Http\Payload;

use Symfony\Component\Validator\Constraints as Assert;

final class CreatePortfolioRequest
{
    #[Assert\NotNull]
    #[Assert\Type('array')]
    #[Assert\All([
        new Assert\Collection([
            'id' => new Assert\Required([
                new Assert\NotNull(),
                new Assert\Type('integer'),
                new Assert\GreaterThan(0),
            ]),
            'shares' => new Assert\Required([
                new Assert\NotNull(),
                new Assert\Type('integer'),
                new Assert\GreaterThanOrEqual(0),
            ]),
        ])
    ])]
    public array $allocations;

    public function __construct(array $allocations = [])
    {
        $this->allocations = $allocations;
    }

    public static function fromArray(array $input): self
    {
        return new self(
            allocations: $input['allocations'] ?? []
        );
    }
}
