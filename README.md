# Symfony Cross-Cutting Concerns Demo

A demonstration application that shows why large classes, especially controllers, (or equally bloated service classes) are a problem — and how to refactor them.

In many Symfony projects, a single controller or service gradually accumulates responsibilities: it validates input, checks authorization, writes logs, measures performance, and still tries to contain the actual business logic. That violates **separation of concerns**: infrastructure code (logging, security, monitoring) gets tangled with domain code (processing an order), making the class hard to read, hard to test in isolation, and painful to change. Add a new cross-cutting requirement and you edit the same giant method again.

This repo starts from that anti-pattern in `MessyOrderService` — one class doing everything — then refactors the same behaviour using the **Proxy** and **Decorator** patterns. Each pattern extracts cross-cutting concerns (logging, validation, authorization, monitoring) into dedicated, composable layers while keeping the core `OrderService` focused on business logic alone. The result is code that is easier to maintain, reuse, and extend without modifying the heart of your application.

## Quick Start

### Option 1: Docker (recommended)

```bash
# Complete setup: build, start, install, demo both patterns, run tests
make quick-start
```

### Option 2: Step by step

```bash
make build
make up
make install
```

#### Proxy Pattern

```bash
make order-proxy
# or: docker-compose exec php php bin/console app:process-order --pattern=proxy
```

#### Decorator Pattern

```bash
make order-decorator
# or: docker-compose exec php php bin/console app:process-order --pattern=decorator
```

#### Custom Order ID and User

```bash
make order PATTERN=decorator ID=ORD-12345
docker-compose exec php php bin/console app:process-order --pattern=decorator --order-id=ORD-12345 --user-id=admin
```

#### Try Authorization (Unauthorized User)

```bash
docker-compose exec php php bin/console app:process-order --pattern=decorator --user-id=hacker
# This will fail with an authorization error
```

### 3. View Logs

```bash
make logs
# or view individual files:
cat var/log/proxy_pattern.log
cat var/log/decorator_pattern.log
cat var/log/dev.log
make logs-tail
```

### 4. Run Tests & Static Analysis

```bash
make test       # PHPUnit (47 tests)
make phpstan    # PHPStan level 8
make ci         # Full CI pipeline locally
```

### 5. Run Benchmarks

```bash
make benchmark
make benchmark-detailed
```

### Host (without Docker)

```bash
make host-install
make host-test
make host-order PATTERN=proxy
make host-benchmark
```

## What This Demonstrates

### Cross-Cutting Concerns

- **Authorization** — User access control with Symfony Security (voters & roles)
- **Logging** — Structured logging with separate channels
- **Validation** — Input validation before processing
- **Monitoring** — Performance tracking and metrics
- **Error Handling** — Comprehensive exception handling

### Design Patterns

- **Proxy Pattern** — Controls access, lazy loading, pre/post processing
- **Decorator Pattern** — Enhances behavior, chainable, flexible composition

### Symfony Integration

- **Symfony Security** — Role-based access control with voters
- **Monolog** — Multi-channel logging system
- **Console Commands** — Interactive CLI with styled output
- **Dependency Injection** — Service configuration with specific loggers
- **Best Practices** — PSR-3 logging, structured data, proper error handling

## Project Structure

```
symfony-cross-cutting-concerns/
├── config/
│   ├── packages/
│   │   ├── monolog.yaml
│   │   ├── security.yaml
│   │   └── ...
│   └── services.yaml
├── benchmarks/
│   └── PatternComparisonBench.php
├── docs/
│   ├── README.md
│   ├── Patterns.md
│   ├── Logging.md
│   ├── Authorization.md
│   ├── Symfony-Security-Implementation.md
│   ├── Testing.md
│   ├── Benchmarks.md
│   └── Docker.md
├── src/
│   ├── Application/
│   │   ├── Orders/
│   │   │   ├── OrderServiceInterface.php
│   │   │   ├── OrderService.php
│   │   │   ├── OrderServiceProxy.php
│   │   │   └── Decorators/
│   │   │       ├── OrderServiceAuthorizationDecorator.php
│   │   │       ├── OrderServiceLoggingDecorator.php
│   │   │       └── OrderInputValidationDecorator.php
│   │   └── UserAuthenticationInterface.php
│   ├── Infrastructure/
│   │   ├── UserAuthenticationService.php
│   │   └── Security/Voter/OrderProcessingVoter.php
│   ├── Presentation/
│   │   └── Command/ProcessOrderCommand.php
│   └── Kernel.php
├── tests/
│   ├── Business/
│   │   ├── OrderServiceTest.php
│   │   ├── OrderServiceProxyTest.php
│   │   ├── OrderServiceAuthorizationDecoratorTest.php
│   │   └── OrderServiceLoggingDecoratorTest.php
│   ├── Decorators/
│   │   └── OrderInputValidationDecoratorTest.php
│   └── bootstrap.php
├── var/log/
├── Dockerfile
├── docker-compose.yml
├── Makefile
└── README.md
```

## Documentation

- **[docs/README.md](docs/README.md)** — Documentation index
- **[docs/Patterns.md](docs/Patterns.md)** — Proxy vs Decorator patterns guide
- **[docs/Logging.md](docs/Logging.md)** — Logging configuration and best practices
- **[docs/Authorization.md](docs/Authorization.md)** — Symfony Security authorization
- **[docs/Symfony-Security-Implementation.md](docs/Symfony-Security-Implementation.md)** — Security implementation summary
- **[docs/Testing.md](docs/Testing.md)** — Testing guide (47 tests)
- **[docs/Benchmarks.md](docs/Benchmarks.md)** — Performance benchmarks
- **[docs/Docker.md](docs/Docker.md)** — Docker setup and Makefile commands

## Key Features

### Proxy Pattern Implementation Example

- Lazy initialization of real service
- Symfony Security authorization with roles and voters
- Pre-processing validation
- Access control using `AuthorizationCheckerInterface`
- Separate logging channel (`proxy_pattern`)

### Decorator Pattern Implementation Example

- Specialized decorators that can be chained:
  - **Authorization Decorator** — User access control with Symfony Security
  - **Logging Decorator** — Performance monitoring and logging
  - **Input Validation Decorator** — Order input validation
- Wraps existing service instances
- Performance monitoring with execution time
- Chainable design (Authorization → Logging → Validation)
- Separate logging channels (`authorization`, `decorator_pattern`)

### Benchmarking

- Performance benchmarks comparing Proxy vs Decorator
- Execution time analysis (Proxy ~15–30% faster)
- Memory usage comparison
- PHPBench integration

## Technologies

- **PHP 8.5+**
- **Symfony 8.0**
- **Symfony Security Bundle** — Role-based access control
- **Monolog** — Logging library
- **PHPUnit 12** — Testing framework
- **PHPStan 2** — Static analysis
- **PHPBench 1.4** — Performance benchmarking
- **Docker & Docker Compose** — Containerization
- **PSR-3** — Logger Interface

## Example Output

### Command Execution

```
Order Processing with Cross-Cutting Concerns
============================================

Using: decorator pattern
------------------------

 Processing order: ORD-12345

Order Items:
------------
 ----------- -------- ---------- ----------
  Product     Price    Quantity   Subtotal
 ----------- -------- ---------- ----------
  Product A   $29.99   2          $59.98
  Product B   $15.50   1          $15.50
  Product C   $99.99   1          $99.99
 ----------- -------- ---------- ----------

 [OK] Order processed successfully!

 ---------------- ---------------
  Order ID         ORD-12345
  Status           processed
  Total            $175.47
  Execution Time   0.33ms
  Pattern Used     Decorator
 ---------------- ---------------
```

### Log Output (Decorator Pattern)

```
[2025-10-04T14:46:15.342100+00:00] authorization.INFO: [AUTHORIZATION] Checking authorization for user {"userId":"user-123","orderId":"ORD-12345"}
[2025-10-04T14:46:15.342200+00:00] authorization.INFO: [AUTHORIZATION] User authorized successfully {"userId":"user-123","orderId":"ORD-12345"}
[2025-10-04T14:46:15.342400+00:00] decorator_pattern.INFO: [LOGGING] Starting order processing {"orderId":"ORD-12345","itemCount":3,"userId":"user-123"}
[2025-10-04T14:46:15.342604+00:00] decorator_pattern.INFO: [LOGGING] Order processing completed {"orderId":"ORD-12345","total":175.47,"executionTime":"0.01ms","userId":"user-123"}
```

## Learning Resources

### Design Patterns

- [Proxy Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/proxy)
- [Decorator Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/decorator)

### Symfony

- [Symfony Logging Documentation](https://symfony.com/doc/current/logging.html)
- [Symfony Console Commands](https://symfony.com/doc/current/console.html)
- [Symfony Service Container](https://symfony.com/doc/current/service_container.html)
- [Symfony Security](https://symfony.com/doc/current/security.html)

## Contributing

This is a demo/educational project. Feel free to:

- Experiment with the code
- Add new patterns
- Enhance logging
- Create additional cross-cutting concerns

## License

This project is for educational purposes.
