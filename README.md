# Symfony Cross-Cutting Concerns Demo

A demonstration application showing how to implement cross-cutting concerns (logging, validation, monitoring) using the **Proxy** and **Decorator** design patterns in Symfony.

## Quick Start

### 1. Install Dependencies

```bash
composer install
```

### 2. Run Examples

#### Proxy Pattern
```bash
php bin/console app:process-order --pattern=proxy
```

#### Decorator Pattern

```bash
php bin/console app:process-order --pattern=decorator
```

#### Custom Order ID and User

```bash
php bin/console app:process-order --pattern=decorator --order-id=ORD-12345 --user-id=admin
```

#### Try Authorization (Unauthorized User)

```bash
php bin/console app:process-order --pattern=decorator --user-id=hacker
# This will fail with an authorization error
```

### 3. View Logs

```bash
# View all logs
ls -lah var/log/

# View proxy pattern logs
cat var/log/proxy_pattern.log

# View decorator pattern logs
cat var/log/decorator_pattern.log

# View main application logs
cat var/log/dev.log

# Follow logs in real-time
tail -f var/log/decorator_pattern.log
```

### 4. Run Tests

```bash
# Run all tests (37 tests, 125+ assertions)
php bin/phpunit

# Run specific test class
php bin/phpunit tests/Business/OrderServiceTest.php

# Run tests with verbose output
php bin/phpunit --verbose
```

### 5. Run Benchmarks

```bash
# Run performance benchmarks
make benchmark
# or: vendor/bin/phpbench run --report=aggregate

# Compare Proxy vs Decorator performance
make benchmark-detailed
```

## What This Demonstrates

### Cross-Cutting Concerns

- ✅ **Authorization** - User access control with Symfony Security (voters & roles)
- ✅ **Logging** - Structured logging with separate channels
- ✅ **Validation** - Input validation before processing
- ✅ **Monitoring** - Performance tracking and metrics
- ✅ **Error Handling** - Comprehensive exception handling

### Design Patterns

- ✅ **Proxy Pattern** - Controls access, lazy loading, pre/post processing
- ✅ **Decorator Pattern** - Enhances behavior, chainable, flexible composition

### Symfony Integration

- ✅ **Symfony Security** - Role-based access control with voters
- ✅ **Monolog** - Multi-channel logging system
- ✅ **Console Commands** - Interactive CLI with styled output
- ✅ **Dependency Injection** - Service configuration with specific loggers
- ✅ **Best Practices** - PSR-3 logging, structured data, proper error handling

## Project Structure

```
symfony-cross-cutting-concerns/
├── config/
│   ├── packages/
│   │   ├── monolog.yaml          # Logging configuration
│   │   └── ...
│   └── services.yaml              # Service definitions with loggers
├── benchmarks/                    # Performance benchmarks
│   └── PatternComparisonBench.php # PHPBench benchmarks
├── docs/                          # Documentation
│   ├── PATTERNS.md                # Pattern comparison & guide
│   ├── LOGGING.md                 # Logging documentation
│   ├── TESTING.md                 # Testing documentation
│   ├── BENCHMARKS.md              # Performance benchmarking
│   └── DOCKER.md                  # Docker setup guide
├── src/
│   ├── Attribute/
│   │   └── RequiresAuthorization.php  # Authorization attribute
│   ├── Business/                  # Business logic layer
│   │   ├── OrderServiceInterface.php
│   │   ├── OrderService.php       # Core service (no concerns)
│   │   ├── OrderServiceProxy.php  # Proxy implementation (with auth)
│   │   ├── OrderServiceAuthorizationDecorator.php  # Authorization decorator
│   │   └── OrderServiceLoggingDecorator.php  # Logging decorator
│   ├── Command/
│   │   └── ProcessOrderCommand.php  # Console command
│   └── Kernel.php
├── tests/                         # Test suite
│   ├── Business/
│   │   ├── OrderServiceTest.php                        # Unit tests
│   │   ├── OrderServiceProxyTest.php                   # Proxy integration tests
│   │   ├── OrderServiceAuthorizationDecoratorTest.php  # Authorization tests
│   │   └── OrderServiceLoggingDecoratorTest.php        # Logging decorator tests
│   └── bootstrap.php
├── var/log/                       # Log files (generated)
│   ├── dev.log                    # Main application logs
│   ├── proxy_pattern.log          # Proxy pattern logs
│   ├── decorator_pattern.log      # Decorator pattern logs (logging)
│   └── authorization.log          # Authorization logs
├── Dockerfile                     # Docker configuration
├── docker-compose.yml             # Docker Compose setup
├── Makefile                       # Convenient make commands
└── README.md                      # This file
```

## Documentation

- **[PATTERNS.md](docs/PATTERNS.md)** - Comprehensive guide to Proxy vs Decorator patterns
- **[LOGGING.md](docs/LOGGING.md)** - Detailed logging configuration and best practices
- **[TESTING.md](docs/TESTING.md)** - Complete testing guide with 27 tests
- **[BENCHMARKS.md](docs/BENCHMARKS.md)** - Performance benchmarks comparing both patterns
- **[DOCKER.md](docs/DOCKER.md)** - Docker setup and Makefile commands

## Key Features

### Proxy Pattern Implementation
- Lazy initialization of real service
- **Symfony Security authorization** with roles and voters (same as decorator)
- Pre-processing validation
- Access control using `AuthorizationCheckerInterface`
- Separate logging channel (`proxy_pattern`)
- **9 integration tests** covering all functionality

### Decorator Pattern Implementation
- **Two specialized decorators that can be chained:**
  - **Authorization Decorator** - User access control with Symfony Security (voters & roles)
  - **Logging Decorator** - Performance monitoring and logging
- Wraps existing service instances
- Performance monitoring with execution time
- Enhanced validation
- Chainable design (Authorization → Logging)
- Separate logging channels (`authorization`, `decorator_pattern`)
- **18 integration tests** ensuring correctness

### Core Business Logic
- Clean separation of concerns
- Pure business logic without cross-cutting concerns
- **10 unit tests** with 100% coverage

### Console Command
- Choose pattern at runtime (`--pattern=proxy|decorator`)
- Custom order IDs (`--order-id=ORD-12345`)
- **User authorization** (`--user-id=user-123` or `--user-id=admin`)
- Styled, user-friendly output
- Helpful information about log locations
- Authorization error demonstration

### Testing
- **37 comprehensive tests** (10 unit + 27 integration)
- **125+ assertions** covering all scenarios
- PHPUnit 12 with modern mocking patterns
- Authorization test coverage
- Fast execution (< 150ms total)

### Benchmarking
- **12 performance benchmarks** comparing Proxy vs Decorator
- Execution time analysis (Proxy ~15-30% faster)
- Memory usage comparison (both patterns efficient)
- Real-world performance insights
- PHPBench integration for accurate measurements

## Technologies

- **PHP 8.2+**
- **Symfony 7.3**
- **Symfony Security Bundle** - Role-based access control
- **Monolog** - Logging library
- **PHPUnit 12** - Testing framework
- **PHPBench 1.4** - Performance benchmarking
- **Docker & Docker Compose** - Containerization
- **PSR-3** - Logger Interface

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

## Contributing

This is a demo/educational project. Feel free to:
- Experiment with the code
- Add new patterns
- Enhance logging
- Create additional cross-cutting concerns

## License

This project is for educational purposes.

---

**Made with ❤️ to demonstrate design patterns and Symfony best practices**

