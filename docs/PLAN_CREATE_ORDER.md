# Implementation Plan: Create Buy Orders

> **IMPORTANT:** This implementation MUST follow the `symfony-ddd-hexagonal` skill conventions for all DDD/Hexagonal Architecture patterns including:
> - Entity structure (private constructor, single `create()` factory)
> - Value Objects (extending shared base classes)
> - Services (ending with verb, single `execute()` method)
> - Repository naming (`[Entity]Repository` / `Mysql[Entity]Repository`)
> - Layer rules (Domain vs Application vs Infrastructure)
> - PHPDoc for typed arrays

## Feature Description

Implement the order creation endpoint that allows buying shares for a portfolio. Orders can be created for:
- Existing allocations (buying more shares)
- New allocations (first purchase of a new asset)

## API Contract

### POST /api/orders

**Request Body:**
```json
{
  "id": 1,
  "portfolio": 1,
  "allocation": 1,
  "shares": 3,
  "type": "buy"
}
```

**Responses:**
- `201` - Order created successfully (empty body)
- `400` - Invalid payload
- `404` - Portfolio not found
- `405` - Method not allowed (PUT, PATCH, DELETE, etc.)

---

## Architecture Analysis

### Bounded Context: **Order**

The Order feature represents a new bounded context with the following characteristics:

1. **Order is an independent entity** - It has its own lifecycle and identity
2. **References Portfolio** - Order belongs to a Portfolio (aggregation relationship)
3. **References Allocation** - Order targets a specific allocation
4. **OrderType** - Enumeration of order types (buy, sell)

### Domain Model

```
Order (Root Entity)
├── OrderId (Value Object)
├── OrderType (Value Object - enum: "buy"|"sell")
├── Shares (Value Object - positive integer)
├── Portfolio (Reference to Portfolio entity)
└── Allocation (Reference to Allocation entity)
```

### Relationships

```
Portfolio 1 <---> * Order
Allocation 1 <---> * Order
```

---

## Implementation Steps

### 1. Domain Layer - Value Objects

**Location:** `src/App/Order/Domain/ValueObject/`

#### 1.1 OrderId
- Extends `IntValueObject`
- Represents the unique identifier of an order

#### 1.2 OrderType
- Extends `StringValueObject`
- Validates type is either "buy" or "sell"
- Factory methods: `buy()` and `sell()`

#### 1.3 OrderShares
- Extends `IntValueObject`
- Validates shares are positive (> 0)

#### 1.4 OrderAllocationId
- Extends `IntValueObject`
- References the allocation ID being bought/sold

### 2. Domain Layer - Entity

**Location:** `src/App/Order/Domain/Model/Order.php`

```php
final class Order
{
    private function __construct(
        private readonly OrderId $id,
        private readonly OrderType $type,
        private readonly OrderShares $shares,
        private readonly OrderAllocationId $allocationId,
        private readonly PortfolioId $portfolioId
    ) {}

    public static function create(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): self;

    // Getters for all properties
}
```

**Key decisions:**
- Store `PortfolioId` and `AllocationId` as references (not full entities)
- This keeps Order as an aggregate root with minimal dependencies
- The repository will validate portfolio existence

### 3. Domain Layer - Repository Interface

**Location:** `src/App/Order/Domain/Repository/OrderRepository.php`

```php
interface OrderRepository
{
    public function save(Order $order): void;
    public function findById(OrderId $id): ?Order;
}
```

### 4. Domain Layer - Service

**Location:** `src/App/Order/Domain/Service/OrderCreator.php`

```php
final readonly class OrderCreator
{
    public function __construct(
        private OrderRepository $orderRepository,
        private PortfolioRepository $portfolioRepository
    ) {}

    public function execute(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): void {
        // 1. Validate portfolio exists (throws if not found)
        // 2. Create order entity
        // 3. Save order
    }
}
```

**Responsibilities:**
- Validates portfolio exists (404 if not found)
- Creates the Order entity
- Persists the order

### 5. Infrastructure Layer - Repository Implementation

**Location:** `src/App/Order/Infrastructure/Persistence/MysqlOrderRepository.php`

```php
final readonly class MysqlOrderRepository implements OrderRepository
{
    public function __construct(private Connection $connection) {}

    public function save(Order $order): void;
    public function findById(OrderId $id): ?Order;
}
```

**Database Schema (orders table):**
```sql
CREATE TABLE orders (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    portfolio_id BIGINT NOT NULL,
    allocation_id BIGINT NOT NULL,
    shares BIGINT NOT NULL CHECK (shares > 0),
    type ENUM('buy', 'sell') NOT NULL,
    status ENUM('pending', 'completed', 'canceled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_portfolio
        FOREIGN KEY (portfolio_id)
        REFERENCES portfolios(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_orders_portfolio_id ON orders(portfolio_id);
CREATE INDEX idx_orders_portfolio_created ON orders(portfolio_id, created_at DESC);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_portfolio_allocation ON orders(portfolio_id, allocation_id);
```

**Design notes:**
- `BIGINT` instead of `INT` for larger ID range and scalability
- `AUTO_INCREMENT` for database-generated IDs (prevents duplicates)
- `ENUM` for `type` and `status` is efficient in MySQL for fixed value sets
- `DATETIME` instead of `TIMESTAMP` for explicit, predictable behavior
- `status` field tracks order lifecycle (pending → completed/canceled)
- `ON DELETE RESTRICT` prevents accidental portfolio deletion with active orders
- `allocation_id` has NO FK to `portfolio_allocations` because orders can be created for new allocations (see Gherkin Scenario 2)
- Multiple indexes for common query patterns and join performance

### 6. Entrypoint Layer - Payload DTOs

**Location:** `src/App/Order/Entrypoint/Http/Payload/`

#### 6.1 CreateOrderRequest
```php
class CreateOrderRequest
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Type('integer')]
        public readonly ?int $id,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
        public readonly ?int $portfolio,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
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

    public static function fromArray(array $data): self;
}
```

### 7. Entrypoint Layer - Controller

**Location:** `src/App/Order/Entrypoint/Http/OrderController.php`

```php
final class OrderController extends BaseController
{
    #[Route('/api/orders', methods: ['POST'])]
    public function create(Request $request): Response
    {
        // 1. Parse JSON (400 on error)
        // 2. Validate payload (400 on violation)
        // 3. Call OrderCreator (404 if portfolio not found)
        // 4. Return 201 created
    }

    #[Route('/api/orders', methods: ['PUT', 'PATCH', 'DELETE'])]
    public function methodNotAllowed(): Response
    {
        return $this->responseMethodNotAllowed();
    }
}
```

### 8. Tests

**Location:** `tests/App/Order/`

#### 8.1 Unit Tests
- `OrderIdTest`
- `OrderTypeTest` - validates buy/sell values
- `OrderSharesTest` - validates positive values
- `OrderTest` - entity creation and getters
- `OrderCreatorTest` - domain service behavior

#### 8.2 Integration Tests
- `MysqlOrderRepositoryTest`
- `CreateOrderEndpointTest` - API scenarios from Gherkin

---

## File Structure

```
src/App/Order/
├── Application/
│   └── Service/           # (not needed - OrderCreator handles logic)
├── Domain/
│   ├── Model/
│   │   └── Order.php
│   ├── Repository/
│   │   └── OrderRepository.php
│   ├── Service/
│   │   └── OrderCreator.php
│   └── ValueObject/
│       ├── OrderId.php
│       ├── OrderType.php
│       ├── OrderShares.php
│       └── OrderAllocationId.php
├── Infrastructure/
│   └── Persistence/
│       └── MysqlOrderRepository.php
└── Entrypoint/
    └── Http/
        ├── OrderController.php
        └── Payload/
            └── CreateOrderRequest.php

tests/App/Order/
├── Domain/
│   ├── ValueObject/
│   │   ├── OrderIdTest.php
│   │   ├── OrderTypeTest.php
│   │   └── OrderSharesTest.php
│   └── Model/
│       └── OrderTest.php
├── Infrastructure/
│   └── Persistence/
│       └── MysqlOrderRepositoryTest.php
└── Entrypoint/
    └── Http/
        └── CreateOrderEndpointTest.php
```

---

## Scenario Implementation Checklist

### Scenario 1: Buy more shares on existing allocation
- [ ] POST to `/api/orders` with valid payload
- [ ] Allocation exists in portfolio
- [ ] Returns 201 with empty body

### Scenario 2: Buy new allocation
- [ ] POST to `/api/orders` with new allocation ID
- [ ] Allocation doesn't exist yet in portfolio
- [ ] Returns 201 with empty body
- [ ] Note: Allocation will be created when portfolio is updated

### Scenario 3: Buy with unknown portfolio
- [ ] POST to `/api/orders` with non-existent portfolio ID
- [ ] Returns 404 with empty body

### Scenario 4: Invalid method
- [ ] PUT to `/api/orders` returns 405
- [ ] PATCH to `/api/orders` returns 405
- [ ] DELETE to `/api/orders` returns 405

### Scenario 5: Invalid payload
- [ ] POST with missing required fields returns 400
- [ ] POST with invalid types returns 400
- [ ] POST with invalid "type" value returns 400
- [ ] POST with shares <= 0 returns 400

---

## Design Decisions

### 1. Order as Separate Bounded Context
Orders have their own lifecycle and identity. They are not part of the Portfolio aggregate.

### 2. Portfolio Reference by ID
Order stores `PortfolioId` instead of full `Portfolio` entity to:
- Avoid circular dependencies
- Keep Order as a clean aggregate root
- Allow lazy loading of portfolio when needed

### 3. OrderCreator in Domain Layer
Since creating an order modifies the system state (adds order to database), it's a Domain Service, not an Application Service.

### 4. Allocation ID in Order
Orders need to track which allocation they affect. This allows:
- Future features: allocation-specific order history
- Querying orders by allocation
- Portfolio rebalancing logic

### 5. No Allocation Validation in Order Creation
The spec shows orders can be created for new allocations (allocation ID 3 in scenario 2). Allocation validation is handled when updating the portfolio.

---

## Dependencies Required

None - all required dependencies are already installed (Doctrine DBAL, Symfony Validator, etc.)

---

## Migration Required

Create `orders` table with MySQL 8.0 best practices:
```sql
CREATE TABLE orders (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    portfolio_id BIGINT NOT NULL,
    allocation_id BIGINT NOT NULL,
    shares BIGINT NOT NULL CHECK (shares > 0),
    type ENUM('buy', 'sell') NOT NULL,
    status ENUM('pending', 'completed', 'canceled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_portfolio
        FOREIGN KEY (portfolio_id)
        REFERENCES portfolios(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_orders_portfolio_id ON orders(portfolio_id);
CREATE INDEX idx_orders_portfolio_created ON orders(portfolio_id, created_at DESC);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_portfolio_allocation ON orders(portfolio_id, allocation_id);
```

---

## Status: PENDING IMPLEMENTATION
