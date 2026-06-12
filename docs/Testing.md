# Testing Documentation

This document explains the comprehensive testing strategy for the Symfony Cross-Cutting Concerns demo application.

## Overview

The application uses [PHPUnit 12](https://phpunit.de/) for testing, installed via the `symfony/test-pack`. We follow Symfony's testing best practices as outlined in the [official documentation](https://symfony.com/doc/current/testing.html).

## Test Statistics

- **Total Tests:** 47
- **Total Assertions:** 207
- **Test Coverage:**
  - Unit Tests: 10 tests for `OrderService`
  - Integration Tests: 37 tests across proxy, decorator, and validation test classes

## Running Tests

### Using Make (recommended)

```bash
make test              # Run all tests
make test-verbose      # Run with testdox output
make test-unit         # Unit tests only
make test-proxy        # Proxy pattern tests
make test-decorator    # Decorator pattern tests
make test-coverage     # With coverage report (requires Xdebug)
make phpstan           # Static analysis (level 8)
make ci                # Full CI check (install + test + phpstan)
```

### Using Docker directly

```bash
docker-compose exec php php bin/phpunit
docker-compose exec php php bin/phpstan analyse
```

### On the host (without Docker)

```bash
php bin/phpunit
make host-test
```

### Run Tests for a Specific Class

```bash
# Test OrderService only
make test-unit
# or: docker-compose exec php php bin/phpunit tests/Business/OrderServiceTest.php

# Test Proxy pattern only
make test-proxy

# Test Decorator pattern only
make test-decorator

# Test input validation decorator
docker-compose exec php php bin/phpunit tests/Decorators/OrderInputValidationDecoratorTest.php
```

### Run Tests with Code Coverage (requires Xdebug)

```bash
make test-coverage
```

## Test Structure

```
tests/
├── bootstrap.php
├── Business/
│   ├── OrderServiceTest.php                        # Unit tests (10 tests)
│   ├── OrderServiceProxyTest.php                   # Integration tests (9 tests)
│   ├── OrderServiceAuthorizationDecoratorTest.php  # Integration tests (8 tests)
│   └── OrderServiceLoggingDecoratorTest.php        # Integration tests (10 tests)
└── Decorators/
    └── OrderInputValidationDecoratorTest.php       # Integration tests (10 tests)
```

## Test Categories

### 1. Unit Tests (`OrderServiceTest`)

**Purpose:** Test the core business logic in isolation without any dependencies.

**What's Tested:**
- ✅ Total calculation accuracy
- ✅ Result structure validation
- ✅ Order ID handling
- ✅ Status assignment
- ✅ Timestamp generation
- ✅ Multiple items processing
- ✅ Empty items handling
- ✅ Decimal price calculations
- ✅ Item data preservation
- ✅ Large quantity handling

**Example:**
```php
public function testProcessOrderCalculatesTotalCorrectly(): void
{
    $orderId = 'TEST-001';
    $items = [
        ['name' => 'Product A', 'price' => 10.00, 'quantity' => 2],
        ['name' => 'Product B', 'price' => 5.50, 'quantity' => 3],
    ];

    $result = $this->orderService->processOrder($orderId, $items, 'user-123');

    $this->assertEquals(36.50, $result['total']);
    $this->assertEquals('user-123', $result['userId']);
}
```

### 2. Integration Tests - Proxy Pattern (`OrderServiceProxyTest`)

**Purpose:** Test the Proxy pattern implementation with mocked logger.

**What's Tested:**
- ✅ Authorization checks before processing
- ✅ Initialization logging (lazy loading)
- ✅ Pre-processing validation
- ✅ Empty items validation
- ✅ Result correctness (including userId)
- ✅ Logging with context data (including userId)
- ✅ Error handling and logging
- ✅ Multiple items calculation
- ✅ Unauthorized user access denial

**Key Features Tested:**
- **Lazy Loading:** Verify service is initialized only when needed
- **Logging:** Ensure all operations are logged
- **Validation:** Check input validation before delegation
- **Delegation:** Confirm calls are forwarded to real service

**Example:**
```php
public function testProcessOrderLogsInitialization(): void
{
    $logMessages = [];
    $this->logger->expects($this->exactly(5))
        ->method('info')
        ->willReturnCallback(function ($message) use (&$logMessages) {
            $logMessages[] = $message;
        });

    $proxy = new OrderServiceProxy($this->logger);
    $result = $proxy->processOrder('TEST-001', [
        ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
    ], 'user-123');

    $this->assertStringContainsString('Checking authorization', $logMessages[0]);
    $this->assertStringContainsString('authorized', $logMessages[1]);
    $this->assertStringContainsString('Initializing real OrderService', $logMessages[2]);
    $this->assertStringContainsString('Before processing order', $logMessages[3]);
    $this->assertStringContainsString('Order processed successfully', $logMessages[4]);
}
```

### 3. Integration Tests - Authorization Decorator (`OrderServiceAuthorizationDecoratorTest`)

**Purpose:** Test the Authorization Decorator with attribute-based access control.

**What's Tested:**
- ✅ Allowed user authorization (user-123)
- ✅ Admin user authorization (admin)
- ✅ Unauthorized user access denial
- ✅ Authorization logging
- ✅ Attribute reading from interface
- ✅ Delegation to inner service
- ✅ Result enhancement (authorizationDecoratorApplied flag)
- ✅ Mock inner service integration

### 4. Integration Tests - Logging Decorator (`OrderServiceLoggingDecoratorTest`)

**Purpose:** Test the Logging Decorator implementation with mocked logger and real/mocked inner service.

**What's Tested:**
- ✅ Start and completion logging (with userId)
- ✅ Empty items validation
- ✅ Item structure validation
- ✅ Result enhancement (execution time, logging decorator flag)
- ✅ Execution time measurement
- ✅ Logging with context (including userId)
- ✅ Delegation to inner service
- ✅ Error logging
- ✅ Mock inner service integration
- ✅ Multiple items calculation

**Key Features Tested:**
- **Wrapping:** Verify decorator wraps inner service correctly
- **Enhancement:** Check additional fields are added to result
- **Performance Monitoring:** Ensure execution time is measured
- **Validation:** Test enhanced validation logic
- **Chainability:** Verify decorator can wrap any OrderServiceInterface

**Example:**
```php
public function testProcessOrderReturnsEnhancedResult(): void
{
    $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
    $result = $decorator->processOrder('TEST-004', [
        ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
    ], 'user-123');

    // Check original fields
    $this->assertArrayHasKey('orderId', $result);
    $this->assertArrayHasKey('total', $result);
    $this->assertArrayHasKey('status', $result);
    $this->assertArrayHasKey('userId', $result);

    // Check enhanced fields added by decorator
    $this->assertArrayHasKey('executionTime', $result);
    $this->assertArrayHasKey('loggingDecoratorApplied', $result);
    $this->assertTrue($result['loggingDecoratorApplied']);
    $this->assertIsFloat($result['executionTime']);
}
```

## Mocking Strategy

### Logger Mocking

We use PHPUnit's mocking framework to create mock loggers:

```php
$this->logger = $this->createMock(LoggerInterface::class);
```

**Why mock the logger?**
- Tests run faster without file I/O
- Tests are isolated from logging infrastructure
- We can verify logging behavior precisely
- No side effects in test environment

### Callback-Based Assertions (PHPUnit 12)

Since `withConsecutive()` was removed in PHPUnit 10+, we use callbacks:

```php
$logMessages = [];
$this->logger->expects($this->exactly(3))
    ->method('info')
    ->willReturnCallback(function ($message) use (&$logMessages) {
        $logMessages[] = $message;
    });

// Later, verify the messages
$this->assertStringContainsString('Expected text', $logMessages[0]);
```

### Inner Service Mocking

For the Decorator tests, we can mock the inner service:

```php
$mockInnerService = $this->createMock(OrderServiceInterface::class);
$mockInnerService->expects($this->once())
    ->method('processOrder')
    ->with('TEST-009', $this->anything())
    ->willReturn([
        'orderId' => 'TEST-009',
        'items' => [],
        'total' => 100.00,
        'status' => 'processed',
        'timestamp' => '2025-10-04 12:00:00',
    ]);
```

This allows testing the decorator independently of the real service implementation.

## Test Patterns

### Arrange-Act-Assert (AAA)

All tests follow the AAA pattern:

```php
public function testSomething(): void
{
    // Arrange - Set up test data and mocks
    $orderId = 'TEST-001';
    $items = [/* ... */];
    
    // Act - Execute the method under test
    $result = $this->orderService->processOrder($orderId, $items);
    
    // Assert - Verify the results
    $this->assertEquals('expected', $result['field']);
}
```

### Setup Method

We use `setUp()` to initialize common test fixtures:

```php
protected function setUp(): void
{
    $this->logger = $this->createMock(LoggerInterface::class);
    $this->innerService = new OrderService();
}
```

This ensures each test starts with a clean state.

## Testing Best Practices Applied

1. **Test Isolation** - Each test is independent
2. **Single Responsibility** - Each test verifies one behavior
3. **Descriptive Names** - Test names clearly describe what they test
4. **No Production Dependencies** - Use mocks for external dependencies
5. **Fast Execution** - All tests run in < 100ms
6. **Consistent Structure** - All tests follow AAA pattern
7. **Comprehensive Coverage** - Test happy paths and edge cases

## CI/CD Integration

These tests are designed to run in CI/CD pipelines:

### GitHub Actions

The project includes [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) which runs PHPUnit and PHPStan inside Docker:

```yaml
name: CI

on:
  push:
    branches: [main, master]
  pull_request:

jobs:
  quality:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - name: Build and start PHP container
        run: |
          docker compose build
          docker compose up -d
      - name: Install dependencies
        run: docker compose exec -T php composer install --no-interaction --prefer-dist
      - name: PHPUnit
        run: docker compose exec -T php php bin/phpunit
      - name: PHPStan
        run: docker compose exec -T php php bin/phpstan analyse --no-progress
```

Run the same checks locally with `make ci`.

### GitLab CI Example

```yaml
test:
  image: docker/compose:latest
  services:
    - docker:dind
  script:
    - docker-compose build
    - docker-compose up -d
    - docker-compose exec -T php composer install
    - docker-compose exec -T php php bin/phpunit
    - docker-compose exec -T php php bin/phpstan analyse --no-progress
```

## Common Test Scenarios

### Testing Validation

```php
public function testProcessOrderValidatesEmptyItems(): void
{
    $this->logger->expects($this->once())
        ->method('warning')
        ->with($this->stringContains('validation failed'));

    $proxy = new OrderServiceProxy($this->logger);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Order must contain at least one item');

    $proxy->processOrder('TEST-002', [], 'user-123');
}
```

### Testing Logging

```php
public function testProcessOrderLogsWithContext(): void
{
    $logCalls = [];
    $this->logger->expects($this->exactly(3))
        ->method('info')
        ->willReturnCallback(function ($message, $context) use (&$logCalls) {
            $logCalls[] = ['message' => $message, 'context' => $context];
        });

    $proxy = new OrderServiceProxy($this->logger);
    $proxy->processOrder('TEST-004', $items);

    $this->assertArrayHasKey('orderId', $logCalls[1]['context']);
}
```

### Testing Performance

```php
public function testProcessOrderMeasuresExecutionTime(): void
{
    $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
    $result = $decorator->processOrder('TEST-005', $items, 'admin');

    $this->assertGreaterThanOrEqual(0, $result['executionTime']);
    $this->assertLessThan(1, $result['executionTime']);
}
```

## Troubleshooting

### Common Issues

**Problem:** Tests fail with "Call to undefined method withConsecutive()"
```
Solution: This method was removed in PHPUnit 10+. Use callback-based assertions instead.
```

**Problem:** "Method info may not return value of type null"
```
Solution: Don't use willReturn(null) for void methods. Just don't set a return value.
```

**Problem:** Tests are slow
```
Solution: Ensure you're using mocks for all external dependencies (logger, database, etc.)
```

## Future Enhancements

Potential test improvements:

1. **Code Coverage Reports** - Generate and track coverage metrics
2. **Performance Benchmarks** - Add performance regression tests
3. **Integration Tests** - Test with real Symfony kernel
4. **E2E Tests** - Add command execution tests
5. **Mutation Testing** - Use infection/infection for mutation testing

## References

- [Symfony Testing Documentation](https://symfony.com/doc/current/testing.html)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PSR-3 Logger Interface](https://www.php-fig.org/psr/psr-3/)
- [Test-Driven Development](https://en.wikipedia.org/wiki/Test-driven_development)

