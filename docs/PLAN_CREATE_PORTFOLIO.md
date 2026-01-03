# Implementation Plan: Create Portfolio Feature

## Overview

Implement a REST API endpoint for creating/updating investment portfolios using DDD/Hexagonal Architecture patterns. The feature will handle PUT requests to `/api/portfolios/{id}` with allocation data, validate payloads, and return appropriate HTTP status codes.

## Requirements Analysis

Based on the feature specification:
- **HTTP Method**: PUT (idempotent create/update)
- **Endpoint**: `/api/portfolios/{id}`
- **Payload**: Array of allocations with `id` and `shares`
- **Validation**: All allocations must have both `id` and `shares`
- **Response Codes**: 200 (success), 400 (invalid payload), 405 (method not allowed)

**Note:** This plan assumes the base structure from `PLAN_BASE_STRUCTURE.md` is already implemented (dependencies, Shared Value Objects, BaseController, etc.).

---

## Phase 1: Portfolio Bounded Context - Value Objects

### 1.1 Directory Structure

```
src/App/Portfolio/Domain/ValueObject/
```

### 1.2 Value Objects to Create

#### PortfolioId
**Location:** `src/App/Portfolio/Domain/ValueObject/PortfolioId.php`

Extends `IntValueObject` from Shared layer.
- Factory method: `fromInt(int $id): self`
- Validation: ID must be positive (> 0)

#### AllocationId
**Location:** `src/App/Portfolio/Domain/ValueObject/AllocationId.php`

Extends `IntValueObject` from Shared layer.
- Factory method: `fromInt(int $id): self`
- Validation: ID must be positive (> 0)

#### AllocationShares
**Location:** `src/App/Portfolio/Domain/ValueObject/AllocationShares.php`

Extends `IntValueObject` from Shared layer.
- Factory method: `fromInt(int $shares): self`
- Validation: Shares cannot be negative (>= 0)

---

## Phase 2: Portfolio Bounded Context - Domain Layer

### 2.1 Domain Models

**Location:** `src/App/Portfolio/Domain/`

#### Allocation Entity
**File:** `Allocation.php`

Following `symfony-ddd-hexagonal` conventions:
- Private constructor
- Single `create()` factory method
- Only Value Objects as parameters (no primitives)
- Max 7 parameters in `create()`

```php
final readonly class Allocation
{
    private function __construct(
        private AllocationId $id,
        private AllocationShares $shares
    ) {}

    public static function create(AllocationId $id, AllocationShares $shares): self
    {
        return new self($id, $shares);
    }

    public function id(): AllocationId
    {
        return $this->id;
    }

    public function shares(): AllocationShares
    {
        return $this->shares;
    }
}
```

#### Portfolio Aggregate Root
**File:** `Portfolio.php`

Following `symfony-ddd-hexagonal` conventions:
- Private constructor
- Single `create()` factory method
- Only Value Objects as parameters

```php
final class Portfolio
{
    private function __construct(
        private PortfolioId $id,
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
```

### 2.2 Repository Interface

**Location:** `src/App/Portfolio/Domain/Repository/`

**File:** `PortfolioRepository.php`

Following naming convention: `{Entity}Repository.php`

```php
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
```

### 2.3 Domain Service

**Location:** `src/App/Portfolio/Domain/Service/`

**File:** `PortfolioCreator.php`

Following `symfony-ddd-hexagonal` conventions:
- Ends with verb (`Creator`)
- Single `execute()` method
- Modifies business logic (Domain layer, not Application)

```php
<?php
declare(strict_types=1);

namespace App\App\Portfolio\Domain\Service;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;

final readonly class PortfolioCreator
{
    public function __construct(
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(
        PortfolioId $portfolioId,
        array $allocationsData
    ): void {
        $allocations = $this->createAllocations($allocationsData);

        $portfolio = $this->portfolioRepository->findById($portfolioId);

        if ($portfolio === null) {
            $portfolio = Portfolio::create($portfolioId, $allocations);
        } else {
            $portfolio->updateAllocations($allocations);
        }

        $this->portfolioRepository->save($portfolio);
    }

    private function createAllocations(array $allocationsData): array
    {
        return array_map(
            fn($allocation) => Allocation::create(
                AllocationId::fromInt($allocation['id']),
                AllocationShares::fromInt($allocation['shares'])
            ),
            $allocationsData
        );
    }
}
```

---

## Phase 3: Infrastructure Layer

### 3.1 Repository Implementation

**Location:** `src/App/Portfolio/Infrastructure/Persistence/`

**File:** `MysqlPortfolioRepository.php`

Following naming convention: `{Technology}{Entity}Repository.php`

```php
<?php
declare(strict_types=1);

namespace App\App\Portfolio\Infrastructure\Persistence;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use Doctrine\DBAL\Connection;

final readonly class MysqlPortfolioRepository implements PortfolioRepository
{
    private const PORTFOLIO_TABLE = 'portfolios';
    private const ALLOCATIONS_TABLE = 'portfolio_allocations';

    public function __construct(
        private Connection $connection
    ) {}

    public function save(Portfolio $portfolio): void
    {
        $this->connection->transactional(function () use ($portfolio) {
            $this->savePortfolio($portfolio);
            $this->saveAllocations($portfolio);
        });
    }

    public function findById(PortfolioId $id): ?Portfolio
    {
        $portfolioData = $this->connection->fetchAssociative(
            'SELECT * FROM ' . self::PORTFOLIO_TABLE . ' WHERE id = ?',
            [$id->value()]
        );

        if ($portfolioData === false) {
            return null;
        }

        $allocationsData = $this->connection->fetchAllAssociative(
            'SELECT * FROM ' . self::ALLOCATIONS_TABLE . ' WHERE portfolio_id = ?',
            [$id->value()]
        );

        $allocations = array_map(
            fn($data) => Allocation::create(
                AllocationId::fromInt($data['allocation_id']),
                AllocationShares::fromInt($data['shares'])
            ),
            $allocationsData
        );

        return Portfolio::create($id, $allocations);
    }

    private function savePortfolio(Portfolio $portfolio): void
    {
        $exists = $this->connection->fetchOne(
            'SELECT 1 FROM ' . self::PORTFOLIO_TABLE . ' WHERE id = ?',
            [$portfolio->id()->value()]
        );

        if ($exists === false) {
            $this->connection->insert(
                self::PORTFOLIO_TABLE,
                ['id' => $portfolio->id()->value()]
            );
        }
    }

    private function saveAllocations(Portfolio $portfolio): void
    {
        $this->connection->delete(
            self::ALLOCATIONS_TABLE,
            ['portfolio_id' => $portfolio->id()->value()]
        );

        foreach ($portfolio->allocations() as $allocation) {
            $this->connection->insert(
                self::ALLOCATIONS_TABLE,
                [
                    'portfolio_id' => $portfolio->id()->value(),
                    'allocation_id' => $allocation->id()->value(),
                    'shares' => $allocation->shares()->value(),
                ]
            );
        }
    }
}
```

---

## Phase 4: Entrypoint Layer - HTTP Controller

### 4.1 Request DTO

**Location:** `src/App/Portfolio/Entrypoint/Http/`

**File:** `CreatePortfolioRequest.php`

```php
<?php
declare(strict_types=1);

namespace App\App\Portfolio\Entrypoint\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreatePortfolioRequest
{
    public function __construct(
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
        public array $allocations
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            allocations: $data['allocations'] ?? []
        );
    }
}
```

### 4.2 Controller

**Location:** `src/App/Portfolio/Entrypoint/Http/`

**File:** `PortfolioController.php`

Extends `BaseController` from Shared layer.

```php
<?php
declare(strict_types=1);

namespace App\App\Portfolio\Entrypoint\Http;

use App\App\Portfolio\Domain\Service\PortfolioCreator;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Shared\Entrypoint\Http\BaseController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PortfolioController extends BaseController
{
    public function __construct(
        private PortfolioCreator $portfolioCreator,
        private ValidatorInterface $validator
    ) {}

    #[Route('/api/portfolios/{id}', methods: ['PUT'])]
    public function create(Request $request, int $id): Response
    {
        try {
            $requestData = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->responseBadRequest();
        }

        $portfolioRequest = CreatePortfolioRequest::fromArray($requestData);

        $violations = $this->validator->validate($portfolioRequest);

        if (count($violations) > 0) {
            return $this->responseBadRequest();
        }

        try {
            $this->portfolioCreator->execute(
                PortfolioId::fromInt($id),
                $portfolioRequest->allocations
            );
        } catch (\InvalidArgumentException) {
            return $this->responseBadRequest();
        }

        return $this->responseEmpty();
    }

    #[Route('/api/portfolios/{id}', methods: ['PATCH', 'POST', 'GET', 'DELETE'])]
    public function methodNotAllowed(): Response
    {
        return $this->responseMethodNotAllowed();
    }
}
```

---

## Phase 5: Database Schema

### 5.1 Migration SQL

Create database schema:

```sql
CREATE TABLE portfolios (
    id INT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE portfolio_allocations (
    portfolio_id INT NOT NULL,
    allocation_id INT NOT NULL,
    shares INT NOT NULL DEFAULT 0,
    PRIMARY KEY (portfolio_id, allocation_id),
    FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE CASCADE
);
```

---

## Phase 6: Testing Strategy

### 6.1 Functional Tests

**Location:** `tests/App/Portfolio/Entrypoint/Http/`

**File:** `PortfolioControllerTest.php`

```php
<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Entrypoint\Http;

use App\Tests\Shared\Infrastructure\TestCase\FunctionalTestCase;

final class PortfolioControllerTest extends FunctionalTestCase
{
    public function testCreatePortfolioWithValidDataReturns200(): void
    {
        $client = static::createClient();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2, 'shares' => 4],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(200);
        $this->assertResponseEmpty();
    }

    public function testCreatePortfolioWithMissingSharesReturns400(): void
    {
        $client = static::createClient();

        $client->request(
            'PUT',
            '/api/portfolios/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'allocations' => [
                    ['id' => 1, 'shares' => 3],
                    ['id' => 2],
                ]
            ])
        );

        $this->assertResponseStatusCodeSame(400);
        $this->assertResponseEmpty();
    }

    public function testPatchMethodReturns405(): void
    {
        $client = static::createClient();
        $client->request('PATCH', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
        $this->assertResponseEmpty();
    }

    public function testPostMethodReturns405(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testGetMethodReturns405(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/portfolios/1');

        $this->assertResponseStatusCodeSame(405);
    }
}
```

### 6.2 Unit Tests

**Location:** `tests/App/Portfolio/Domain/Model/`

**File:** `AllocationTest.php`

```php
<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class AllocationTest extends UnitTestCase
{
    public function testCreateAllocation(): void
    {
        $id = AllocationId::fromInt(1);
        $shares = AllocationShares::fromInt(5);

        $allocation = Allocation::create($id, $shares);

        $this->assertSame($id, $allocation->id());
        $this->assertSame($shares, $allocation->shares());
    }
}
```

**File:** `PortfolioTest.php`

```php
<?php
declare(strict_types=1);

namespace App\Tests\App\Portfolio\Domain\Model;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use App\Tests\Shared\Infrastructure\TestCase\UnitTestCase;

final class PortfolioTest extends UnitTestCase
{
    public function testCreatePortfolio(): void
    {
        $portfolioId = PortfolioId::fromInt(1);
        $allocations = [
            Allocation::create(
                AllocationId::fromInt(1),
                AllocationShares::fromInt(3)
            ),
            Allocation::create(
                AllocationId::fromInt(2),
                AllocationShares::fromInt(4)
            ),
        ];

        $portfolio = Portfolio::create($portfolioId, $allocations);

        $this->assertSame($portfolioId, $portfolio->id());
        $this->assertCount(2, $portfolio->allocations());
    }

    public function testUpdateAllocations(): void
    {
        $portfolio = Portfolio::create(
            PortfolioId::fromInt(1),
            [
                Allocation::create(AllocationId::fromInt(1), AllocationShares::fromInt(3))
            ]
        );

        $newAllocations = [
            Allocation::create(AllocationId::fromInt(2), AllocationShares::fromInt(5))
        ];

        $portfolio->updateAllocations($newAllocations);

        $this->assertCount(1, $portfolio->allocations());
        $this->assertSame(2, $portfolio->allocations()[0]->id()->value());
    }
}
```

---

## Implementation Order

### Step 1: Domain Layer (45 min)
1. Create Value Objects (PortfolioId, AllocationId, AllocationShares)
2. Create Models (Allocation, Portfolio)
3. Create Repository interface (PortfolioRepository)
4. Create Domain Service (PortfolioCreator)

### Step 2: Infrastructure Layer (30 min)
1. Implement MysqlPortfolioRepository
2. Create database schema

### Step 3: Entrypoint Layer (30 min)
1. Create CreatePortfolioRequest DTO
2. Create PortfolioController with routes

### Step 4: Testing (60 min)
1. Write functional tests for controller
2. Write unit tests for domain models
3. Run tests and fix any issues

### Step 5: Validation (15 min)
1. Test all scenarios from requirements
2. Verify HTTP status codes
3. Verify validation errors

---

## Validation Checklist

- [ ] PUT /api/portfolios/1 with valid allocations returns 200
- [ ] PUT /api/portfolios/1 with missing shares returns 400
- [ ] PATCH /api/portfolios/1 returns 405
- [ ] POST /api/portfolios/1 returns 405
- [ ] GET /api/portfolios/1 returns 405
- [ ] DELETE /api/portfolios/1 returns 405
- [ ] Response body is empty for all scenarios
- [ ] All files have `declare(strict_types=1)`
- [ ] All services have single `execute()` method
- [ ] All entities have private constructor and `create()` factory
- [ ] All parameters use Value Objects, not primitives
- [ ] Repository interface: `PortfolioRepository.php`
- [ ] Repository impl: `MysqlPortfolioRepository.php`
- [ ] Controller extends `BaseController`
- [ ] Controller uses response helper methods

---

## Potential Challenges & Solutions

### Challenge 1: JSON Validation
**Issue:** Symfony Validator may not validate nested arrays properly
**Solution:** Use `Assert\All` with `Assert\Collection` for nested validation

### Challenge 2: Method Not Allowed
**Issue:** Symfony may return 405 automatically but response body might not be empty
**Solution:** Create explicit route for disallowed methods returning empty 405

### Challenge 3: Database Transactions
**Issue:** Portfolio and allocations must be saved atomically
**Solution:** Use `$connection->transactional()` for atomic operations

### Challenge 4: Idempotency
**Issue:** PUT should be idempotent - calling multiple times should not duplicate data
**Solution:** Repository checks if portfolio exists, updates if so, creates if not

---

## Dependencies (from Base Structure)

### Internal Dependencies
- Shared Value Objects (IntValueObject)
- BaseController from Shared layer
- Doctrine DBAL Connection (autowired)
- Symfony Validator (autowired)

---

### Critical Files for Implementation

Based on this plan, the 5 most critical files to implement first are:

1. **src/App/Portfolio/Domain/ValueObject/PortfolioId.php** - Portfolio identifier VO
2. **src/App/Portfolio/Domain/Model/Portfolio.php** - Core aggregate root
3. **src/App/Portfolio/Domain/Service/PortfolioCreator.php** - Domain service
4. **src/App/Portfolio/Entrypoint/Http/PortfolioController.php** - HTTP endpoint
5. **src/App/Portfolio/Infrastructure/Persistence/MysqlPortfolioRepository.php** - Data persistence

These files form the critical path: VOs → domain model → domain service → controller → persistence.
