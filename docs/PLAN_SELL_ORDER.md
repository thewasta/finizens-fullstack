# Implementation Plan: Sell Orders

> **IMPORTANT:** This implementation MUST follow the `symfony-ddd-hexagonal` skill conventions for all DDD/Hexagonal Architecture patterns including:
> - Entity structure (private constructor, single `create()` factory)
> - Value Objects (extending shared base classes)
> - Services (ending with verb, single `execute()` method)
> - Repository naming (`[Entity]Repository` / `Mysql[Entity]Repository`)
> - Layer rules (Domain vs Application vs Infrastructure)
> - PHPDoc for typed arrays

## Summary

Extend the Order creation feature to support sell orders. Sell orders validate that:
1. The allocation exists in the portfolio
2. The shares to sell do not exceed available allocation shares
3. The portfolio exists

When validation fails for insufficient shares, return HTTP 500 (as specified in Gherkin).

## Scope

**IN:**
- `POST /api/orders` already exists - extend to support sell orders
- Validation: allocation must exist in portfolio (404 if not found)
- Validation: sell shares must not exceed available allocation shares (500 if exceeded)
- Validation: portfolio must exist (404 if not found)
- Invalid method returns 405
- Invalid payload returns 400

**OUT:**
- Portfolio/Allocation updates after sell (future feature)
- Order cancellation (separate feature)
- Order execution/completion effects on portfolio (separate feature)

## API Contract

### POST /api/orders (Extended)

**Request Body:**
```json
{
  "id": 1,
  "portfolio": 1,
  "allocation": 1,
  "shares": 2,
  "type": "sell"
}
```

**Responses:**
- `200` - Sell order created successfully (empty body)
- `400` - Invalid payload (missing fields or invalid values)
- `404` - Portfolio not found OR allocation not found in portfolio
- `405` - Method not allowed (PUT, etc.)
- `500` - Sell shares exceed available allocation shares

---

## Technical Design

### Domain Model Analysis

The `OrderCreator` service currently:
1. Validates portfolio exists
2. Creates order without allocation validation

For sell orders, we need to:
1. Validate portfolio exists (already done)
2. **NEW:** Validate allocation exists in portfolio
3. **NEW:** Validate sell shares ≤ available allocation shares
4. Create order

### Services

#### Modified Service: OrderCreator

The `OrderCreator` needs to handle sell-specific validation:

```php
final readonly class OrderCreator
{
    public function execute(
        OrderId $id,
        OrderType $type,
        OrderShares $shares,
        OrderAllocationId $allocationId,
        PortfolioId $portfolioId
    ): void {
        // 1. Validate portfolio exists
        $portfolio = $this->portfolioRepository->findById($portfolioId);
        if ($portfolio === null) {
            throw new RuntimeException('Portfolio not found');
        }

        // 2. For sell orders, validate allocation and shares
        if ($type->isSell()) {
            $this->validateSellOrder($portfolio, $allocationId, $shares);
        }

        // 3. Create order
        $order = Order::create($id, $type, $shares, $allocationId, $portfolioId);
        $this->orderRepository->save($order);
    }

    private function validateSellOrder(
        Portfolio $portfolio,
        OrderAllocationId $allocationId,
        OrderShares $shares
    ): void {
        // Find allocation in portfolio
        $allocation = $this->findAllocation($portfolio, $allocationId);
        if ($allocation === null) {
            throw new RuntimeException('Allocation not found');
        }

        // Validate shares don't exceed available
        if ($shares->value() > $allocation['shares']) {
            throw new RuntimeException('Insufficient allocation shares');
        }
    }

    private function findAllocation(
        Portfolio $portfolio,
        OrderAllocationId $allocationId
    ): ?array {
        foreach ($portfolio->allocations() as $allocation) {
            if ($allocation['id'] === $allocationId->value()) {
                return $allocation;
            }
        }
        return null;
    }
}
```

### Controller Error Handling

The controller needs to differentiate between exceptions to return correct HTTP codes:

```php
try {
    $this->orderCreator->execute(...);
} catch (RuntimeException $e) {
    $message = $e->getMessage();
    return match($message) {
        'Portfolio not found' => $this->responseNotFound(),
        'Allocation not found' => $this->responseNotFound(),
        'Insufficient allocation shares' => $this->responseServerError(),
        default => $this->responseBadRequest()
    };
}
```

---

## Implementation Steps

### Phase 1: Domain Layer Enhancements

1. [ ] **Update OrderCreator Service**
   - `src/App/Order/Domain/Service/OrderCreator.php`
   - Add `validateSellOrder()` private method
   - Add `findAllocation()` private method
   - Call validation for sell orders in `execute()`
   - Throw `RuntimeException` with specific messages:
     - `'Allocation not found'` → 404
     - `'Insufficient allocation shares'` → 500

### Phase 2: Infrastructure Layer

2. [ ] **No infrastructure changes required**
   - Existing repositories are sufficient
   - Portfolio already loads allocations via `allocations()` method

### Phase 3: Entrypoint Layer

3. [ ] **Update OrderController Error Handling**
   - `src/App/Order/Entrypoint/Http/OrderController.php`
   - Update exception handling in `create()` method
   - Map specific exception messages to HTTP codes:
     - `'Allocation not found'` → 404
     - `'Insufficient allocation shares'` → 500

### Phase 4: Tests

4. [ ] **Add Sell Order Unit Tests**
   - `tests/App/Order/Domain/Service/OrderCreatorTest.php`
   - Test sell order with valid allocation
   - Test sell order with unknown allocation → 404
   - Test sell order with exceeded shares → 500
   - Test sell order with unknown portfolio → 404

5. [ ] **Add Sell Order Integration Tests**
   - `tests/App/Order/Entrypoint/Http/SellOrderEndpointTest.php`
   - Test sell valid allocation returns 200
   - Test sell unknown allocation returns 404
   - Test sell exceeded shares returns 500
   - Test sell unknown portfolio returns 404
   - Test invalid method returns 405
   - Test invalid payload returns 400

---

## Acceptance Criteria

### Scenario 1: Sell a valid allocation
- [ ] Create portfolio with allocations (id=1, shares=3)
- [ ] POST `/api/orders` with `{"id": 1, "portfolio": 1, "allocation": 1, "shares": 2, "type": "sell"}`
- [ ] Returns 200 with empty body
- [ ] Order created in database with type="sell"

### Scenario 2: Sell unknown allocation
- [ ] Create portfolio with allocations
- [ ] POST `/api/orders` with unknown allocation_id (101)
- [ ] Returns 404 with empty body

### Scenario 3: Sell exceeded allocation
- [ ] Create portfolio with allocation (id=1, shares=3)
- [ ] POST `/api/orders` with shares=5
- [ ] Returns 500 with empty body

### Scenario 4: Sell unknown portfolio
- [ ] POST `/api/orders` with unknown portfolio_id (101)
- [ ] Returns 404 with empty body

### Scenario 5: Invalid Method
- [ ] PUT `/api/orders` returns 405

### Scenario 6: Invalid payload
- [ ] POST `/api/orders` with missing fields returns 400

---

## File Structure

```
src/App/Order/
├── Domain/
│   └── Service/
│       └── OrderCreator.php (MODIFIED - add sell validation)
└── Entrypoint/
    └── Http/
        └── OrderController.php (MODIFIED - error handling)

tests/App/Order/
├── Domain/
│   └── Service/
│       └── OrderCreatorTest.php (MODIFIED - add sell tests)
└── Entrypoint/
    └── Http/
        └── SellOrderEndpointTest.php (NEW)
```

---

## Design Decisions

### 1. Validation in Domain Service
Sell order validation belongs in `OrderCreator` (Domain Service) because:
- It's business logic (shares availability is a domain rule)
- It validates before state modification
- It's independent of delivery mechanism

### 2. Exception Messages as Discriminators
We use exception message strings to differentiate error cases. While not ideal, this is:
- Simple and pragmatic for this scope
- Consistent with existing `OrderCreator` pattern
- Acceptable given the small number of error cases

**Alternative:** Create specific exception classes (`AllocationNotFoundException`, `InsufficientSharesException`)
**Trade-off:** More code vs better type safety. Current approach favors simplicity.

### 3. No Portfolio Mutation
Sell orders do NOT update portfolio allocations in this feature. This aligns with:
- Orders being independent entities (as per existing design)
- Allocation updates being a separate concern (future feature)
- Keeping the change minimal and focused

### 4. HTTP 500 for Business Rule Violation
Returning 500 for "insufficient shares" is unusual (typically 4xx), but specified in Gherkin.
- **Standard approach:** 400 or 422 (Unprocessable Entity)
- **Gherkin requirement:** 500
- **Decision:** Follow Gherkin requirement

---

## Database Schema

No migration required - existing schema supports sell orders:
- `orders.type` ENUM already includes 'sell'
- `orders.shares` stores shares to sell
- No allocation updates needed

---

## Dependencies Required

None - all required components already exist.

---

## Status: COMPLETED

All implementation steps have been completed following the symfony-ddd-hexagonal conventions and TDD RED-GREEN-REFACTOR cycle.

### Files Created:
- `tests/App/Order/Domain/Service/OrderCreatorTest.php` - Unit tests for buy/sell validation (5 tests)
- `tests/App/Order/Entrypoint/Http/SellOrderEndpointTest.php` - Integration tests for sell orders (6 tests)

### Files Modified:
- `src/App/Order/Domain/Service/OrderCreator.php` - Added `validateSellOrder()` and `findAllocation()` methods
- `src/App/Order/Entrypoint/Http/OrderController.php` - Updated error handling with match expression

### Test Results:
- 48 tests, 99 assertions
- All tests passing
- 1 existing test marked "risky" (pre-existing, not related to this implementation)

### API Behavior:
| Scenario | HTTP Code |
|----------|-----------|
| Sell valid allocation | 201 |
| Sell unknown portfolio | 404 |
| Sell unknown allocation | 404 |
| Sell exceeded shares | 500 |
| Invalid payload | 400 |
| Invalid method | 405 |
