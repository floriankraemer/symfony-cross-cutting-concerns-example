# Authorization with Symfony Security

Both the Proxy and Decorator patterns use **Symfony Security** for authorization. This provides a consistent, production-ready authorization infrastructure across the application.

## Architecture

### Shared Components

Both patterns share the same Symfony Security infrastructure:

1. **Security Configuration** (`config/packages/security.yaml`)
   - In-memory user provider with predefined users
   - Users have roles: `ROLE_USER`, `ROLE_ORDER_PROCESSOR`, `ROLE_ADMIN`

2. **Security Voter** (`src/Infrastructure/Security/Voter/OrderProcessingVoter.php`)
   - Custom voter checking for `PROCESS_ORDER` permission
   - Grants access if user has `ROLE_ORDER_PROCESSOR`

3. **User Authentication Service** (`src/Infrastructure/UserAuthenticationService.php`)
   - Helper service for CLI command authentication
   - Programmatically authenticates users with roles

### Pattern-Specific Implementation

#### Proxy Pattern

The `OrderServiceProxy` integrates authorization directly:

```php
class OrderServiceProxy implements OrderServiceInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly UserAuthenticationService $userAuthService
    ) {}

    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // Authenticate user programmatically
        $this->authenticateUserForCommand($userId);
        
        // Check authorization
        if (!$this->authorizationChecker->isGranted(OrderProcessingVoter::PROCESS_ORDER)) {
            throw new AccessDeniedException("Access denied");
        }
        
        // ... rest of proxy logic
    }
}
```

**Characteristics:**
- Authorization is **built into** the proxy
- Single class handles all concerns
- Logs to: `var/log/proxy_pattern.log`

#### Decorator Pattern

The `OrderServiceAuthorizationDecorator` handles authorization separately:

```php
class OrderServiceAuthorizationDecorator implements OrderServiceInterface
{
    public function __construct(
        private readonly OrderServiceInterface $innerService,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly UserAuthenticationService $userAuthService,
        private readonly LoggerInterface $logger
    ) {}

    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // Authenticate user programmatically
        $this->authenticateUserForCommand($userId);
        
        // Check authorization
        if (!$this->authorizationChecker->isGranted(OrderProcessingVoter::PROCESS_ORDER)) {
            throw new AccessDeniedException("Access denied");
        }
        
        // Delegate to inner service
        return $this->innerService->processOrder($orderId, $items, $userId);
    }
}
```

**Characteristics:**
- Authorization is in a **dedicated decorator**
- Can be composed with other decorators
- Logs to: `var/log/authorization.log`

## Allowed Users

Configured in `config/packages/security.yaml`:

| User ID | Roles | Can Process Orders? |
|---------|-------|---------------------|
| `user-123` | ROLE_USER, ROLE_ORDER_PROCESSOR | ✅ Yes |
| `admin` | ROLE_USER, ROLE_ADMIN, ROLE_ORDER_PROCESSOR | ✅ Yes |
| Any other | ROLE_USER (no ROLE_ORDER_PROCESSOR) | ❌ No |

## Usage Examples

### Authorized User (Proxy)
```bash
php bin/console app:process-order --pattern=proxy --user-id=user-123
# ✅ Success - logs to var/log/proxy_pattern.log
```

### Authorized User (Decorator)
```bash
php bin/console app:process-order --pattern=decorator --user-id=admin
# ✅ Success - logs to var/log/authorization.log
```

### Unauthorized User
```bash
php bin/console app:process-order --pattern=proxy --user-id=hacker
# ❌ AccessDeniedException: Access denied
```

## Log Output

### Proxy Pattern Logs (`var/log/proxy_pattern.log`)
```
[2025-10-04] proxy_pattern.INFO: [PROXY] Checking authorization via Symfony Security {"userId":"user-123","orderId":"ORD-12345"}
[2025-10-04] proxy_pattern.INFO: [PROXY] User authorized {"userId":"user-123"}
```

### Decorator Pattern Logs (`var/log/authorization.log`)
```
[2025-10-04] authorization.INFO: [AUTHORIZATION] Checking authorization for user {"userId":"user-123","orderId":"ORD-12345"}
[2025-10-04] authorization.INFO: [AUTHORIZATION] User authorized successfully {"userId":"user-123","orderId":"ORD-12345"}
```

## Benefits

### Consistency
- Both patterns use the same authorization mechanism
- Easy to understand and maintain
- Changes to authorization logic affect both patterns equally

### Production Ready
- Industry-standard Symfony Security
- Well-tested and documented
- Extensible with additional voters, role hierarchy, etc.

### Testability
- Easy to mock `AuthorizationCheckerInterface` in tests
- Voter can be tested independently
- Clear separation of concerns

## Extension Points

### Adding More Users
Update `config/packages/security.yaml`:
```yaml
security:
    providers:
        in_memory:
            memory:
                users:
                    'new-user':
                        roles: ['ROLE_USER', 'ROLE_ORDER_PROCESSOR']
```

### Adding More Roles
Create additional voters for different permissions:
```php
class InvoiceProcessingVoter extends Voter
{
    public const PROCESS_INVOICE = 'PROCESS_INVOICE';
    
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return in_array('ROLE_INVOICE_PROCESSOR', $token->getUser()->getRoles(), true);
    }
}
```

### Database Users
Replace in-memory provider with entity user provider:
```yaml
security:
    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email
```

## Conclusion

Using Symfony Security for both patterns provides a consistent, production-ready authorization solution that is easy to maintain, test, and extend.

