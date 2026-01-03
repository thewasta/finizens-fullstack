<?php
declare(strict_types=1);

namespace App\App\Order\Entrypoint\Http\Payload;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateOrderRequest
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Type('integer')]
        #[Assert\GreaterThan(0)]
        public readonly ?int $id,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
        #[Assert\GreaterThan(0)]
        public readonly ?int $portfolio,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
        #[Assert\GreaterThan(0)]
        public readonly ?int $allocation,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
        #[Assert\GreaterThan(0)]
        public readonly ?int $shares,

        #[Assert\NotNull]
        #[Assert\Type('string')]
        #[Assert\Choice(choices: ['buy', 'sell'])]
        public readonly ?string $type
    ) {}

    public static function fromArray(array $input): self
    {
        return new self(
            id: $input['id'] ?? null,
            portfolio: $input['portfolio'] ?? null,
            allocation: $input['allocation'] ?? null,
            shares: $input['shares'] ?? null,
            type: $input['type'] ?? null
        );
    }
}
