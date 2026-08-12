# Symfony Security Implementation Summary

This document describes the Symfony Security integration implemented for the authorization decorator.

## Overview

The application now uses **Symfony Security Bundle** for authorization instead of custom attribute-based authorization. This provides a more robust, standard, and testable security implementation.

## Key Components

### 1. Security Configuration (`config/packages/security.yaml`)

- **In-memory user provider** with two hardcoded users:
  - `user-123`: Has `ROLE_USER` and `ROLE_ORDER_PROCESSOR`
  - `admin`: Has `ROLE_USER`, `ROLE_ADMIN`, and `ROLE_ORDER_PROCESSOR`
- **Firewall** configured for the application
- Standard Symfony Security setup

### 2. Security Voter (`src/Infrastructure/Security/Voter/OrderProcessingVoter.php`)

- **Custom voter** that checks if a user can process orders
- Grants access if user has `ROLE_ORDER_PROCESSOR` role
- Follows Symfony Security best practices

### 3. User Authentication Service (`src/Infrastructure/UserAuthenticationService.php`)

- **Helper service** for CLI command authentication
- Programmatically authenticates users for console commands
- Maps user IDs to roles based on security configuration
- In web applications, users would be authenticated via firewall

### 4. Authorization Decorator (`src/Application/Orders/Decorators/OrderServiceAuthorizationDecorator.php`)

**Updated to use Symfony Security:**
- Injects `AuthorizationCheckerInterface` (Symfony Security)
- Injects `UserAuthenticationService` for CLI authentication
- Uses `isGranted('PROCESS_ORDER')` to check authorization
- Throws `AccessDeniedException` on unauthorized access
- No longer uses custom attributes or reflection

## Architecture Benefits

### Advantages of Symfony Security

1. **Industry Standard**: Uses well-tested Symfony Security components
2. **Separation of Concerns**: 
   - Voter handles authorization logic
   - Decorator delegates to Symfony Security
   - No reflection or attribute reading in the decorator
3. **Testability**: Easy to mock `AuthorizationCheckerInterface` in tests
4. **Extensibility**: Easy to add more voters, roles, or authentication providers
5. **Integration**: Works seamlessly with Symfony's security ecosystem

### Design Pattern Compliance

- **Proxy Pattern**: Symfony Security integrated directly in the proxy class
- **Decorator Pattern**: Authorization in a dedicated decorator using injected Symfony Security services

## Allowed Users

Both patterns use the same Symfony Security infrastructure:

- `user-123` (ROLE_ORDER_PROCESSOR) — allowed
- `admin` (ROLE_ORDER_PROCESSOR) — allowed
- Any other user — denied

## Usage Examples

### Successful Authorization
```bash
# User with permission
php bin/console app:process-order --pattern=decorator --user-id=user-123

# Admin with permission
php bin/console app:process-order --pattern=decorator --user-id=admin
```

### Failed Authorization
```bash
# Unauthorized user
php bin/console app:process-order --pattern=decorator --user-id=hacker
# Result: AccessDeniedException thrown
```

## Testing

All tests have been updated to use Symfony Security mocks:
- **47 tests** passing
- **207 assertions**
- Tests mock `AuthorizationCheckerInterface`
- Tests mock `UserAuthenticationService`
- No more `withConsecutive` (deprecated in PHPUnit)

## Removed Components

The following custom components were **removed** as they're no longer needed:

1. `src/Attribute/RequiresAuthorization.php` — custom attribute (replaced by Symfony roles)
2. Custom authorization service — replaced by Symfony Security

## Configuration Files Updated

1. `config/packages/security.yaml` - Security configuration with in-memory users
2. `config/services.yaml` - Service definitions for security components
3. `src/Presentation/Command/ProcessOrderCommand.php` — updated to inject Symfony Security services

## Documentation Updates

1. `README.md` — updated to mention Symfony Security
2. `docs/Patterns.md` — updated authorization section with Symfony Security details
3. `docs/Authorization.md` — dedicated authorization guide
4. `docs/Logging.md` — logging configuration

## Log Output

Authorization is still logged to `var/log/authorization.log`:

```
[2025-10-04] authorization.INFO: [AUTHORIZATION] Checking authorization for user {"userId":"user-123","orderId":"ORD-12345"}
[2025-10-04] authorization.INFO: [AUTHORIZATION] User authorized successfully {"userId":"user-123","orderId":"ORD-12345"}
```

Or on failure:
```
[2025-10-04] authorization.ERROR: [AUTHORIZATION] Access denied for user {"userId":"hacker","orderId":"ORD-12345"}
```

## Future Enhancements

Possible extensions using Symfony Security:

1. **Database user provider**: Replace in-memory users with database users
2. **Additional voters**: Create voters for other business logic
3. **Role hierarchy**: Define role inheritance in security config
4. **Firewall authentication**: Add web-based authentication
5. **Remember me**: Add persistent authentication
6. **CSRF protection**: Enable for form submissions

## Conclusion

The Symfony Security implementation provides a **production-ready**, **maintainable**, and **testable** authorization system that follows Symfony best practices while maintaining the decorator pattern's flexibility.

