<?php
declare(strict_types=1);

namespace App\App\Order\Entrypoint\Http;

use App\App\Order\Application\Service\OrderFinder;
use App\App\Order\Domain\Service\OrderCompleter;
use App\App\Order\Domain\Service\OrderCreator;
use App\App\Order\Domain\ValueObject\OrderAllocationId;
use App\App\Order\Domain\ValueObject\OrderId;
use App\App\Order\Domain\ValueObject\OrderShares;
use App\App\Order\Domain\ValueObject\OrderType;
use App\App\Order\Entrypoint\Http\Payload\CompleteOrderRequest;
use App\App\Order\Entrypoint\Http\Payload\CreateOrderRequest;
use App\App\Order\Entrypoint\Http\Payload\OrderResponse;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Shared\Entrypoint\Http\BaseController;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class OrderController extends BaseController
{
    public function __construct(
        private OrderCreator $orderCreator,
        private OrderCompleter $orderCompleter,
        private OrderFinder $orderFinder,
        private ValidatorInterface $validator
    ) {}

    #[Route('/api/orders', methods: ['GET'])]
    public function list(): Response
    {
        $orders = $this->orderFinder->execute();

        $data = array_map(
            fn($order) => OrderResponse::fromDomain($order)->toArray(),
            $orders
        );

        return $this->json($data);
    }

    #[Route('/api/orders', methods: ['POST'])]
    public function create(Request $request): Response
    {
        try {
            $requestData = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->responseBadRequest(empty: true);
        }

        $orderRequest = CreateOrderRequest::fromArray($requestData ?? []);

        $violations = $this->validator->validate($orderRequest);

        if (count($violations) > 0) {
            return $this->responseBadRequest(empty: true);
        }

        $orderType = OrderType::from($orderRequest->type);

        try {
            $this->orderCreator->execute(
                OrderId::from($orderRequest->id),
                $orderType,
                OrderShares::from($orderRequest->shares),
                OrderAllocationId::from($orderRequest->allocation),
                PortfolioId::from($orderRequest->portfolio)
            );
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
            return match($message) {
                'Portfolio not found',
                'Allocation not found' => $this->responseNotFound(),
                'Insufficient allocation shares' => $this->responseServerError(),
                default => $this->responseServerError()
            };
        } catch (\InvalidArgumentException) {
            return $this->responseBadRequest(empty: true);
        }

        if ($orderType->isSell()) {
            return $this->responseEmpty();
        }

        return $this->responseEmpty(status: Response::HTTP_CREATED);
    }

    #[Route('/api/orders/{id}', methods: ['PATCH'])]
    public function complete(Request $request, int $id): Response
    {
        try {
            $requestData = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->responseBadRequest(empty: true);
        }

        $completeRequest = CompleteOrderRequest::fromArray($requestData ?? []);

        $violations = $this->validator->validate($completeRequest);

        if (count($violations) > 0) {
            return $this->responseBadRequest(empty: true);
        }

        try {
            $this->orderCompleter->execute(OrderId::from($id));
        } catch (RuntimeException $e) {
            return $this->responseNotFound();
        }

        return $this->responseEmpty();
    }

    #[Route('/api/orders', methods: ['PUT', 'DELETE', 'PATCH'])]
    public function methodNotAllowed(): Response
    {
        return $this->responseMethodNotAllowed();
    }

    #[Route('/api/orders/{id}', methods: ['DELETE', 'POST', 'PUT'])]
    public function deleteNotAllowed(): Response
    {
        return $this->responseMethodNotAllowed();
    }
}
