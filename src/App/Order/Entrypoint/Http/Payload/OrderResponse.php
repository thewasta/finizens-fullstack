<?php
declare(strict_types=1);

namespace App\App\Order\Entrypoint\Http\Payload;

use App\App\Order\Domain\Model\Order;

final class OrderResponse
{
    private function __construct(
        private readonly int $id,
        private readonly string $type,
        private readonly int $shares,
        private readonly int $allocation,
        private readonly int $portfolio,
        private readonly string $status
    ) {}

    public static function fromDomain(Order $order): self
    {
        return new self(
            $order->id()->value(),
            $order->type()->value(),
            $order->shares()->value(),
            $order->allocationId()->value(),
            $order->portfolioId()->value(),
            $order->status()->value()
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'shares' => $this->shares,
            'allocation' => $this->allocation,
            'portfolio' => $this->portfolio,
            'status' => $this->status,
        ];
    }
}
