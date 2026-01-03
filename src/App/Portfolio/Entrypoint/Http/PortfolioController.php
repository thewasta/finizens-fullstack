<?php
declare(strict_types=1);

namespace App\App\Portfolio\Entrypoint\Http;

use App\App\Portfolio\Application\Service\PortfolioFinder;
use App\App\Portfolio\Domain\Service\PortfolioCreator;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\App\Portfolio\Entrypoint\Http\Payload\CreatePortfolioRequest;
use App\App\Portfolio\Entrypoint\Http\Payload\PortfolioResponse;
use App\Shared\Entrypoint\Http\BaseController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PortfolioController extends BaseController
{
    public function __construct(
        private PortfolioCreator $portfolioCreator,
        private PortfolioFinder $portfolioFinder,
        private ValidatorInterface $validator
    ) {}

    #[Route('/api/portfolios/{id}', methods: ['PUT'])]
    public function create(Request $request, int $id): Response
    {
        try {
            $requestData = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->responseBadRequest(empty: true);
        }

        $portfolioRequest = CreatePortfolioRequest::fromArray($requestData);

        $violations = $this->validator->validate($portfolioRequest);

        if (count($violations) > 0) {
            return $this->responseBadRequest(empty: true);
        }

        try {
            $this->portfolioCreator->execute(
                PortfolioId::from($id),
                $portfolioRequest->allocations
            );
        } catch (\InvalidArgumentException) {
            return $this->responseBadRequest(empty: true);
        }

        return $this->responseEmpty();
    }

    #[Route('/api/portfolios/{id}', methods: ['GET'])]
    public function get(int $id): Response
    {
        try {
            $portfolio = $this->portfolioFinder->execute(PortfolioId::from($id));
        } catch (\InvalidArgumentException) {
            return $this->responseBadRequest(empty: true);
        }

        if ($portfolio === null) {
            return $this->responseNotFound();
        }

        return $this->json(PortfolioResponse::fromDomain($portfolio)->toArray());
    }

    #[Route('/api/portfolios/{id}', methods: ['PATCH', 'POST', 'DELETE'])]
    public function methodNotAllowed(): Response
    {
        return $this->responseMethodNotAllowed();
    }

    #[Route('/portfolio', methods: ['GET'])]
    public function dashboard(): Response
    {
        return $this->render('portfolio/dashboard.html.twig');
    }
}
