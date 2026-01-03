<?php
declare(strict_types=1);

namespace App\App\Order\Entrypoint\Http\Payload;

use Symfony\Component\Validator\Constraints as Assert;

final class CompleteOrderRequest
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Type('string')]
        #[Assert\Choice(choices: ['completed'])]
        public readonly ?string $status
    ) {}

    public static function fromArray(array $input): self
    {
        return new self(
            status: $input['status'] ?? null
        );
    }
}
