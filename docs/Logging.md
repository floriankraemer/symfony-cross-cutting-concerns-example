# Logging Configuration

This document explains the comprehensive logging setup for the Symfony Cross-Cutting Concerns demo application.

## Overview

The application uses [Monolog](https://github.com/Seldaek/monolog), integrated through the [MonologBundle](https://symfony.com/doc/current/logging.html), to provide structured logging with multiple channels and separate log files for different concerns.

## Logging Channels

The application defines dedicated logging channels for different parts of the system:

| Channel | Purpose | Log File |
|---------|---------|----------|
| `app` | Main application logs (command execution) | `var/log/dev.log` |
| `proxy_pattern` | Logs from Proxy pattern implementation | `var/log/proxy_pattern.log` |
| `decorator_pattern` | Logs from Logging Decorator implementation | `var/log/decorator_pattern.log` |
| `authorization` | Logs from Authorization Decorator implementation | `var/log/authorization.log` |
| `order_service` | Reserved for order service business logic | `var/log/order_service.log` |

## Configuration Files

### Monolog Configuration
**Location:** `config/packages/monolog.yaml`

```yaml
monolog:
    channels:
        - deprecation
        - order_service
        - proxy_pattern
        - decorator_pattern
        - authorization
```

### Service Configuration
**Location:** `config/services.yaml`

The services are configured to receive specific logger instances:

```yaml
App\Application\Orders\OrderServiceProxy:
    arguments:
        $logger: '@monolog.logger.proxy_pattern'

App\Application\Orders\Decorators\OrderServiceLoggingDecorator:
    arguments:
        $logger: '@monolog.logger.decorator_pattern'

App\Application\Orders\Decorators\OrderServiceAuthorizationDecorator:
    arguments:
        $logger: '@monolog.logger.authorization'

App\Presentation\Command\ProcessOrderCommand:
    arguments:
        $proxyLogger: '@monolog.logger.proxy_pattern'
        $decoratorLogger: '@monolog.logger.decorator_pattern'
        $authorizationLogger: '@monolog.logger.authorization'
        $mainLogger: '@logger'
```

## Log Handlers (Development Environment)

In the `dev` environment, the application uses multiple handlers:

1. **Main Handler** - Logs to `var/log/dev.log`
   - Logs all messages except events and pattern-specific logs
   - Level: DEBUG and above
   
2. **Order Service Handler** - Logs to `var/log/order_service.log`
   - Only logs from the `order_service` channel
   - Level: DEBUG and above
   
3. **Proxy Pattern Handler** - Logs to `var/log/proxy_pattern.log`
   - Only logs from the `proxy_pattern` channel
   - Level: DEBUG and above
   
4. **Decorator Pattern Handler** - Logs to `var/log/decorator_pattern.log`
   - Only logs from the `decorator_pattern` channel (Logging Decorator)
   - Level: DEBUG and above
   
5. **Authorization Handler** - Logs to `var/log/authorization.log`
   - Only logs from the `authorization` channel (Authorization Decorator)
   - Level: DEBUG and above
   
6. **Console Handler** - Outputs to console during CLI commands
   - Excludes event, doctrine, and console channels

## What Gets Logged

### Main Application Log (`dev.log`)
- Command execution start and completion
- Pattern selection and initialization
- Command-level errors
- General application flow

**Example:**
```
[2025-10-04T14:46:11.187922+00:00] app.INFO: Order processing command started {"pattern":"proxy","orderId":"ORD-PROXY-001"} []
[2025-10-04T14:46:11.195376+00:00] app.DEBUG: Initializing proxy pattern service [] []
[2025-10-04T14:46:11.213984+00:00] app.INFO: Order processing command completed successfully {"pattern":"proxy","orderId":"ORD-PROXY-001"} []
```

### Proxy Pattern Log (`proxy_pattern.log`)
- Service initialization (lazy loading)
- Pre-processing validation
- Order processing execution
- Post-processing results
- Errors specific to proxy operations

**Example:**
```
[2025-10-04T14:46:11.202476+00:00] proxy_pattern.INFO: [PROXY] Initializing real OrderService... [] []
[2025-10-04T14:46:11.202855+00:00] proxy_pattern.INFO: [PROXY] Before processing order {"orderId":"ORD-PROXY-001","itemCount":3} []
[2025-10-04T14:46:11.202977+00:00] proxy_pattern.INFO: [PROXY] Order processed successfully {"orderId":"ORD-PROXY-001","total":175.47} []
```

### Authorization Log (`authorization.log`)
- Authorization checks
- User access validation
- Access denied attempts
- Allowed user IDs verification

**Example:**
```
[2025-10-04T14:46:15.342100+00:00] authorization.INFO: [AUTHORIZATION] Checking authorization for user {"userId":"user-123","orderId":"ORD-001"} []
[2025-10-04T14:46:15.342200+00:00] authorization.INFO: [AUTHORIZATION] User authorized successfully {"userId":"user-123","orderId":"ORD-001"} []
```

### Decorator Pattern Log (`decorator_pattern.log`)
- Order processing start (Logging Decorator)
- Validation checks
- Performance metrics (execution time)
- Post-processing completion
- Enhanced result information
- Errors specific to logging decorator operations

**Example:**
```
[2025-10-04T14:46:15.342400+00:00] decorator_pattern.INFO: [LOGGING] Starting order processing {"orderId":"ORD-DECORATOR-001","itemCount":3,"userId":"user-123"} []
[2025-10-04T14:46:15.342604+00:00] decorator_pattern.INFO: [LOGGING] Order processing completed {"orderId":"ORD-DECORATOR-001","total":175.47,"executionTime":"0.01ms","userId":"user-123"} []
```

## Log Levels

The application uses standard PSR-3 log levels:

| Level | When to Use | Example |
|-------|-------------|---------|
| **DEBUG** | Detailed diagnostic information | Service initialization, pattern selection |
| **INFO** | Informational messages | Order processing started/completed |
| **WARNING** | Warning messages | Validation failures (recoverable) |
| **ERROR** | Error conditions | Processing failures, exceptions |
| **CRITICAL** | Critical conditions | System failures |

## Viewing Logs

### View All Logs
```bash
tail -f var/log/dev.log
```

### View Proxy Pattern Logs Only
```bash
tail -f var/log/proxy_pattern.log
```

### View Decorator Pattern Logs Only
```bash
tail -f var/log/decorator_pattern.log
```

### View Authorization Logs Only
```bash
tail -f var/log/authorization.log
```

### View All Pattern Logs Simultaneously
```bash
tail -f var/log/proxy_pattern.log var/log/decorator_pattern.log var/log/authorization.log
```

### Search Logs
```bash
# Find all error logs
grep ERROR var/log/dev.log

# Find logs for a specific order
grep "ORD-PROXY-001" var/log/*.log

# Search with context
grep -C 3 "error" var/log/dev.log
```

## Production Configuration

In production (`when@prod`), the configuration uses the `fingers_crossed` handler:

- **Activation:** Only writes logs when an ERROR level or higher occurs
- **Buffer Size:** Keeps last 50 messages
- **Output:** Writes to `php://stderr` in JSON format
- **Benefit:** Reduces log volume in production while capturing full context when errors occur

This approach is ideal for containerized applications and cloud deployments.

## Benefits of Separate Log Channels

1. **Clarity** - Easy to track specific pattern behavior
2. **Debugging** - Isolate issues to specific implementations
3. **Monitoring** - Monitor different patterns independently
4. **Performance Analysis** - Compare performance between patterns
5. **Development** - Focus on one pattern without noise from others

## Best Practices

### Using the Logger in Your Code

```php
use Psr\Log\LoggerInterface;

class MyService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function doSomething(string $id): void
    {
        // Use structured logging with context
        $this->logger->info('Operation started', [
            'operation' => 'doSomething',
            'id' => $id,
        ]);

        try {
            // Your code here
            $this->logger->debug('Processing step completed');
        } catch (\Exception $e) {
            $this->logger->error('Operation failed', [
                'operation' => 'doSomething',
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
```

### Structured Logging

Always use the second parameter for context:

```php
// ✅ GOOD - Structured data
$logger->info('Order processed', [
    'orderId' => $orderId,
    'total' => $total,
    'items' => count($items)
]);

// ❌ BAD - String interpolation
$logger->info("Order $orderId processed with total $total");
```

### Log Message Conventions

- Use descriptive, consistent message prefixes: `[PROXY]`, `[LOGGING]`, `[AUTHORIZATION]`
- Use past tense for completed actions: "Order processed"
- Use present continuous for ongoing actions: "Processing order"
- Include relevant context data in the second parameter
- Always include `userId` in authorization and order processing logs

## Rotating Log Files

For production, consider using log rotation to prevent disk space issues.

### Using Monolog's Rotating File Handler

Edit `config/packages/prod/monolog.yaml`:

```yaml
monolog:
    handlers:
        main:
            type: rotating_file
            path: "%kernel.logs_dir%/%kernel.environment%.log"
            level: debug
            max_files: 10  # Keep last 10 days
```

### Using logrotate (Linux)

Create `/etc/logrotate.d/symfony-app`:

```
/path/to/your/app/var/log/*.log {
    daily
    rotate 14
    compress
    delaycompress
    notifempty
    missingok
    create 0644 www-data www-data
}
```

## Further Reading

- [Symfony Logging Documentation](https://symfony.com/doc/current/logging.html)
- [Monolog Documentation](https://github.com/Seldaek/monolog/doc)
- [PSR-3 Logger Interface](https://www.php-fig.org/psr/psr-3/)
- [How to Log Messages to Different Files](https://symfony.com/doc/current/logging/channels_handlers.html)

