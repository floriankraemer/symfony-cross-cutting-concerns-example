# Cross-Cutting Concerns: Proxy vs Decorator Pattern

This project demonstrates two different approaches to implementing cross-cutting concerns (logging, validation, monitoring, etc...) in Symfony applications.

## What are Cross-Cutting Concerns?

Cross-cutting concerns are aspects of a program that affect multiple modules across, such as:

- **Authorization** (implemented in this project)
- **Logging** (implemented in this project)
- **Validation** (implemented in this project)
- **Performance monitoring** (implemented in this project)
- Caching
- Transaction management
- Error handling

## The Order Service Example

We have a simple `OrderService` that processes orders. Instead of cluttering the business logic with logging, validation, and monitoring code, we use design patterns to add these concerns separately.

## Pattern 1: Proxy Pattern

**Location:** `src/Business/OrderServiceProxy.php`

### Key Characteristics:

- **Controls access** to the real service
- **Creates the real service internally** (lazy loading)
- Acts as a **substitute** or placeholder
- Implements the same interface as the target

### When to Use:

- Lazy loading (create expensive objects only when needed)
- Access control (check permissions before allowing access)
- Remote proxy (represent an object in a different address space)
- Smart reference (additional actions when object is accessed)

### Code Example:

```php
// Proxy creates and controls the real service
$proxy = new OrderServiceProxy($logger);
$result = $proxy->processOrder($orderId, $items);
```

### Run Example:

```bash
php bin/console app:process-order --pattern=proxy
```

## Pattern 2: Decorator Pattern

**Locations:** 
- `src/Business/OrderServiceAuthorizationDecorator.php` - Authorization
- `src/Business/OrderServiceLoggingDecorator.php` - Logging & Monitoring

### Key Characteristics:

- **Wraps an existing service** instance
- **Enhances behavior** without modifying the original
- Can be **chained** with multiple decorators
- More flexible composition

### When to Use:

- Adding responsibilities to individual objects dynamically
- Extending functionality without subclassing
- Chaining multiple enhancements
- Following Open/Closed Principle (open for extension, closed for modification)

### Code Example:

```php
// Decorator wraps an existing service
$baseService = new OrderService();
$decorator = new OrderServiceLoggingDecorator($baseService, $logger);
$result = $decorator->processOrder($orderId, $items, $userId);

// Chain multiple decorators (Authorization → Logging)
$baseService = new OrderService();
$authorizedService = new OrderServiceAuthorizationDecorator($baseService, $authLogger);
$loggedService = new OrderServiceLoggingDecorator($authorizedService, $logger);
$result = $loggedService->processOrder($orderId, $items, $userId);
```

### Run Example:
```bash
php bin/console app:process-order --pattern=decorator
```

## Key Differences

| Aspect | Proxy | Decorator |
|--------|-------|-----------|
| **Purpose** | Control access to object | Add new functionality |
| **Object Creation** | Creates real object internally | Receives object as dependency |
| **Interface** | Same as real object | Same as wrapped object |
| **Chaining** | Typically not chained | Designed for chaining |
| **Focus** | Access control, lazy loading | Behavior enhancement |
| **Relationship** | Manages object lifecycle | Wraps existing object |

## Cross-Cutting Concerns Implemented

Both patterns add the following concerns to the order processing:

1. **Authorization**: User access control (see [LOGGING.md](LOGGING.md) for details)
   - **Both patterns use Symfony Security** with the same infrastructure:
     - Uses `AuthorizationCheckerInterface` and `OrderProcessingVoter`
     - Role-based access control: `ROLE_ORDER_PROCESSOR` required
     - In-memory users: `user-123` and `admin` (configured in `security.yaml`)
   - Proxy pattern:
     - Authorization built into the proxy class
     - Logs to: `var/log/proxy_pattern.log`
   - Decorator pattern:
     - Authorization in dedicated `OrderServiceAuthorizationDecorator`
     - Logs to: `var/log/authorization.log`
2. **Logging**: Before and after processing
   - Proxy pattern logs to: `var/log/proxy_pattern.log`
   - Decorator pattern logs to: `var/log/decorator_pattern.log`
   - Command logs to: `var/log/dev.log`
3. **Validation**: Check if items exist and are valid
4. **Performance Monitoring**: Track execution time (Logging Decorator)
5. **Error Handling**: Catch and log exceptions

## Project Structure

```
src/
├── Business/
│   ├── OrderServiceInterface.php           # Contract for all implementations
│   ├── OrderService.php                    # Core business logic (no concerns)
│   ├── OrderServiceProxy.php               # Proxy pattern (Symfony Security auth)
│   ├── OrderServiceAuthorizationDecorator.php  # Authorization decorator (Symfony Security)
│   └── OrderServiceLoggingDecorator.php    # Logging decorator
├── Security/
│   └── Voter/
│       └── OrderProcessingVoter.php        # Symfony Security Voter (shared by both patterns)
├── Service/
│   └── UserAuthenticationService.php       # Helper for CLI authentication (shared by both patterns)
└── Command/
    └── ProcessOrderCommand.php             # Console command to demo both patterns
```

## Running the Examples

### Basic usage (uses Decorator by default):
```bash
php bin/console app:process-order
```

### Using Proxy pattern:
```bash
php bin/console app:process-order --pattern=proxy
```

### Using Decorator pattern with custom order ID and user:
```bash
php bin/console app:process-order --pattern=decorator --order-id=ORD-12345 --user-id=admin
```

### Test authorization (unauthorized user will fail):
```bash
php bin/console app:process-order --pattern=decorator --user-id=hacker
```

### View help:
```bash
php bin/console app:process-order --help
```

### View logs:

```bash
# View proxy pattern logs
tail -f var/log/proxy_pattern.log

# View decorator pattern logs
tail -f var/log/decorator_pattern.log

# View main application logs
tail -f var/log/dev.log

# View all pattern logs simultaneously
tail -f var/log/proxy_pattern.log var/log/decorator_pattern.log
```

See [LOGGING.md](LOGGING.md) for comprehensive logging documentation.

## Which Pattern Should You Choose?

### Choose **Proxy** when you need to:
- Implement lazy loading
- Add access control or security checks
- Create a placeholder for expensive operations
- Have control over object creation

### Choose **Decorator** when you need to:
- Add multiple enhancements that can be combined
- Follow Open/Closed Principle
- Add functionality without modifying existing code
- Create flexible, composable solutions

## Symfony Integration

Both patterns work seamlessly with Symfony's dependency injection:

```yaml
# config/services.yaml

services:
    # Base service
    App\Business\OrderService: ~

    # Using Proxy
    app.order_service.proxy:
        class: App\Business\OrderServiceProxy
        arguments:
            $logger: '@logger'

    # Using Decorator (chained)
    app.order_service.decorated:
        class: App\Business\Decorators\OrderServiceLoggingDecorator
        arguments:
            $innerService: '@app.order_service.authorized'
            $logger: '@monolog.logger.decorator_pattern'
    
    app.order_service.authorized:
        class: App\Business\Decorators\OrderServiceAuthorizationDecorator
        arguments:
            $innerService: '@App\Business\OrderService'
            $logger: '@monolog.logger.authorization'
```

## Further Reading

- [Proxy Pattern](https://refactoring.guru/design-patterns/proxy)
- [Decorator Pattern](https://refactoring.guru/design-patterns/decorator)
- [Symfony Service Decoration](https://symfony.com/doc/current/service_container/service_decoration.html)

