# Implementation Plan: Complete Order

> **IMPORTANT:** This implementation MUST follow the `symfony-ddd-hexagonal` skill conventions for all DDD/Hexagonal Architecture patterns including:
> - Entity structure (private constructor, single `create()` factory)
> - Value Objects (extending shared base classes)
> - Services (ending with verb, single `execute()` method)
> - Repository naming (`[Entity]Repository` / `Mysql[Entity]Repository`)
> - Layer rules (Domain vs Application vs Infrastructure)
> - PHPDoc for typed arrays

## Summary

Implement order completion endpoint that changes an order status from "pending" to "completed". This is a state transition operation that validates the order exists before completing it.

## Scope

**IN:**
- PATCH `/api/orders/{id}` endpoint to complete orders
- OrderStatus value object (pending, completed, canceled)
- OrderCompleter domain service
- Validation: order must exist (404 if not found)

**OUT:**
- Portfolio/Allocation updates (orders are independent entities)
- Order cancellation feature (future work)
- Order modification (immutable after creation)

## API Contract

### PATCH /api/orders/{id}

**Request Body:**
```json
{
  "status": "completed"
}
```

**Responses:**
- `200` - Order completed successfully (empty body)
- `400` - Invalid payload (missing status or invalid value)
- `404` - Order not found
- `405` - Method not allowed (DELETE, etc.)

---

## Technical Design

### Domain Model Analysis

The Order entity already exists with a `status` field in the database. We need to:

1. **Add OrderStatus Value Object** - Represent valid order statuses
2. **Add status to Order entity** - Track order lifecycle
3. **Create OrderCompleter service** - Handle completion logic

### Entities

#### Modified Entity: Order
```php
final class Order
{
    private function __construct(
        private readonly OrderId $id,
        private readonly OrderType $type,
        private readonly OrderShares $shares,
        private readonly OrderAllocationId $allocationId,
        private readonly PortfolioId $portfolioId,
        private OrderStatus $status  // NEW: mutable status
    ) {}

    public static function create(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): self {
        return new self(
            $id,
            $type,
            $shares,
            $allocationId,
            $portfolioId,
            OrderStatus::pending()  // Default status
        );
    }

    public function complete(): void
    {
        $this->status = OrderStatus::completed();
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }
}
```

### Value Objects

#### OrderStatus
```php
final class OrderStatus extends StringValueObject
{
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';
    public const CANCELED = 'canceled';

    public static function from(string $value): static
    {
        if (!in_array($value, [self::PENDING, self::COMPLETED, self::CANCELED], true)) {
            throw new \InvalidArgumentException('Invalid order status');
        }
        return parent::from($value);
    }

    public static function pending(): self { /* ... */ }
    public static function completed(): self { /* ... */ }
    public static function canceled(): self { /* ... */ }

    public function isPending(): bool { /* ... */ }
    public function isCompleted(): bool { /* ... */ }
}
```

### Services

#### OrderCompleter (Domain Service)
```php
final readonly class OrderCompleter
{
    public function __construct(
        private OrderRepository $orderRepository
    ) {}

    public function execute(OrderId $id): void
    {
        $order = $this->orderRepository->findById($id);

        if ($order === null) {
            throw new \RuntimeException('Order not found');
        }

        $order->complete();
        $this->orderRepository->save($order);
    }
}
```

### Repository Updates

#### OrderRepository - Add update method
```php
interface OrderRepository
{
    public function save(Order $order): void;      // INSERT or UPDATE
    public function findById(OrderId $id): ?Order;
}
```

#### MysqlOrderRepository - Implement upsert
```php
public function save(Order $order): void
{
    // Check if exists
    $existing = $this->connection->fetchOne(
        'SELECT id FROM ' . self::TABLE . ' WHERE id = ?',
        [$order->id()->value()]
    );

    if ($existing) {
        // UPDATE
        $this->connection->update(
            self::TABLE,
            ['status' => $order->status()->value()],
            ['id' => $order->id()->value()]
        );
    } else {
        // INSERT
        $this->connection->insert(/* ... */);
    }
}
```

---

## Implementation Steps

### Phase 1: Domain Layer

1. [ ] **Create OrderStatus Value Object**
   - `src/App/Order/Domain/ValueObject/OrderStatus.php`
   - Extends `StringValueObject`
   - Factory methods: `pending()`, `completed()`, `canceled()`
   - Validation in `from()` method
   - Helper methods: `isPending()`, `isCompleted()`, `isCanceled()`

2. [ ] **Update Order Entity**
   - Add `OrderStatus $status` property (mutable)
   - Update constructor to accept status with default
   - Update `create()` to use `OrderStatus::pending()`
   - Add `complete()` method
   - Add `status()` getter
   - Keep all other methods unchanged

3. [ ] **Create OrderCompleter Domain Service**
   - `src/App/Order/Domain/Service/OrderCompleter.php`
   - Constructor: `OrderRepository`
   - `execute(OrderId $id): void` method
   - Throws `RuntimeException` if order not found
   - Calls `$order->complete()` and saves

### Phase 2: Infrastructure Layer

4. [ ] **Update MysqlOrderRepository**
   - Modify `save()` to handle INSERT vs UPDATE
   - Check if order exists before deciding
   - Use `Connection::update()` for existing orders
   - Only update `status` field (order is immutable except status)

5. [ ] **Update OrderRepository Interface**
   - Document that `save()` handles both INSERT and UPDATE
   - Add PHPDoc for clarity

### Phase 3: Entrypoint Layer

6. [ ] **Create CompleteOrderRequest Payload**
   - `src/App/Order/Entrypoint/Http/Payload/CompleteOrderRequest.php`
   - Property: `public readonly ?string $status`
   - Validation: `#[Assert\NotNull]`, `#[Assert\Choice]`
   - Factory: `fromArray(array $data): self`

7. [ ] **Update OrderController**
   - Add route: `#[Route('/api/orders/{id}', methods: ['PATCH'])]`
   - Method: `complete(Request $request, int $id): Response`
   - Parse JSON (400 on error)
   - Validate payload (400 on violation)
   - Call OrderCompleter (404 if not found)
   - Return 200 on success
   - Add DELETE route for 405

### Phase 4: Tests

8. [ ] **OrderStatus Unit Tests**
   - `tests/App/Order/Domain/ValueObject/OrderStatusTest.php`
   - Test factory methods
   - Test validation
   - Test helper methods

9. [ ] **Order Entity Update Tests**
   - Update `tests/App/Order/Domain/Model/OrderTest.php`
   - Test `create()` uses pending status
   - Test `complete()` changes status to completed
   - Test `status()` getter

10. [ ] **OrderCompleter Unit Tests**
    - `tests/App/Order/Domain/Service/OrderCompleterTest.php`
    - Test completion of existing order
    - Test 404 when order not found

11. [ ] **CompleteOrderEndpoint Integration Tests**
    - `tests/App/Order/Entrypoint/Http/CompleteOrderEndpointTest.php`
    - Test complete order returns 200
    - Test unknown order returns 404
    - Test invalid payload returns 400
    - Test DELETE returns 405

---

## Acceptance Criteria

### Scenario 1: Complete a buy order
- [ ] Create portfolio with allocations
- [ ] Create buy order
- [ ] PATCH `/api/orders/1` with `{"status": "completed"}`
- [ ] Returns 200 with empty body
- [ ] Order status in DB is "completed"

### Scenario 2: Unknown order
- [ ] PATCH `/api/orders/401` with valid payload
- [ ] Returns 404 with empty body

### Scenario 3: Invalid method
- [ ] DELETE `/api/orders/1` returns 405

### Scenario 4: Invalid payload
- [ ] PATCH `/api/orders/1` without body returns 400
- [ ] PATCH with invalid status value returns 400

---

## File Structure

```
src/App/Order/
├── Domain/
│   ├── Model/
│   │   └── Order.php (MODIFIED - add status)
│   ├── ValueObject/
│   │   └── OrderStatus.php (NEW)
│   ├── Service/
│   │   └── OrderCompleter.php (NEW)
│   └── Repository/
│       └── OrderRepository.php (MODIFIED - documentation)
├── Infrastructure/
│   └── Persistence/
│       └── MysqlOrderRepository.php (MODIFIED - upsert logic)
└── Entrypoint/
    └── Http/
        ├── OrderController.php (MODIFIED - add complete route)
        └── Payload/
            └── CompleteOrderRequest.php (NEW)

tests/App/Order/
├── Domain/
│   ├── Model/
│   │   └── OrderTest.php (MODIFIED - add status tests)
│   ├── ValueObject/
│   │   └── OrderStatusTest.php (NEW)
│   └── Service/
│       └── OrderCompleterTest.php (NEW)
└── Entrypoint/
    └── Http/
        └── CompleteOrderEndpointTest.php (NEW)
```

---

## Design Decisions

### 1. Mutable Status Field
Order status is the ONLY mutable field. This reflects real-world order lifecycle where status changes but order details (shares, allocation, type) are immutable.

### 2. Domain Service for Completion
`OrderCompleter` is a Domain Service (not Application) because it:
- Modifies business state (order status)
- Contains business logic (validation)
- Is independent of delivery mechanism

### 3. Upsert in Repository
The `save()` method handles both INSERT and UPDATE. This keeps the service layer clean - the service doesn't need to know if the order exists.

### 4. Status as Value Object
`OrderStatus` is a VO, not an enum, because:
- VOs can have methods (`isCompleted()`)
- VOs allow future extensions (timestamp, reason)
- Follows project's existing VO pattern

---

## Database Schema

No migration required - `status` field already exists in `orders` table:

```sql
status ENUM('pending', 'completed', 'canceled') NOT NULL DEFAULT 'pending'
```

---

## Dependencies Required

None - all required dependencies are already installed.

---

## Status: COMPLETED

All implementation steps have been completed following the symfony-ddd-hexagonal conventions and TDD RED-GREEN-REFACTOR cycle.

### Files Created:
- `src/App/Order/Domain/ValueObject/OrderStatus.php` - Status VO with factory methods
- `src/App/Order/Domain/Service/OrderCompleter.php` - Domain service for completing orders
- `src/App/Order/Entrypoint/Http/Payload/CompleteOrderRequest.php` - Request payload DTO
- `tests/App/Order/Domain/ValueObject/OrderStatusTest.php` - Unit tests
- `tests/App/Order/Domain/Service/OrderCompleterTest.php` - Unit tests
- `tests/App/Order/Entrypoint/Http/CompleteOrderEndpointTest.php` - Integration tests

### Files Modified:
- `src/App/Order/Domain/Model/Order.php` - Added status field, complete() method, reconstitute()
- `src/App/Order/Infrastructure/Persistence/MysqlOrderRepository.php` - Upsert logic, status handling
- `src/App/Order/Entrypoint/Http/OrderController.php` - Added PATCH /api/orders/{id} endpoint
- `tests/App/Order/Domain/Model/OrderTest.php` - Added status tests

### Test Results:
- 68 tests, 111 assertions
- All tests passing
- 1 existing test marked "risky" (pre-existing, not related to this implementation)
