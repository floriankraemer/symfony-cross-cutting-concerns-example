# Documentation

Welcome to the Symfony Cross-Cutting Concerns documentation!

## Available Documentation

### Core Concepts

**[Patterns.md](Patterns.md)** — Design Patterns Guide
- Comprehensive comparison of Proxy vs Decorator patterns
- When to use each pattern
- Code examples and use cases
- Key differences and trade-offs
- Symfony integration examples

### Implementation Guides

**[Logging.md](Logging.md)** — Logging Configuration
- Monolog setup and configuration
- Multiple logging channels
- Separate log files for each pattern
- Structured logging best practices
- Production vs development configuration

**[Authorization.md](Authorization.md)** — Authorization with Symfony Security
- Shared security infrastructure (voters, roles)
- Proxy vs Decorator authorization implementation
- Allowed users and usage examples
- Extension points for production use

**[Symfony-Security-Implementation.md](Symfony-Security-Implementation.md)** — Security Implementation Summary
- Migration from custom attributes to Symfony Security
- Key components and architecture benefits
- Configuration and testing notes

**[Testing.md](Testing.md)** — Testing Guide
- Complete test suite documentation (47 tests across 5 test classes)
- Unit and integration testing strategies
- PHPUnit 12 modern patterns
- Container-based commands and CI/CD integration

**[Benchmarks.md](Benchmarks.md)** — Performance Benchmarks
- PHPBench setup and usage
- Proxy vs Decorator performance comparison
- Execution time and memory analysis
- Makefile and Docker commands

**[Docker.md](Docker.md)** — Docker Setup
- Docker and Docker Compose configuration
- Makefile commands reference (`make test`, `make phpstan`, `make ci`)
- Development workflow
- CI/CD integration
- Troubleshooting guide

## Quick Links

### Getting Started

1. Read [../README.md](../README.md) for project overview
2. Check [Docker.md](Docker.md) for setup instructions (`make quick-start`)
3. Review [Patterns.md](Patterns.md) to understand the design patterns

### For Developers

- Want to understand the patterns? → [Patterns.md](Patterns.md)
- Need to configure logging? → [Logging.md](Logging.md)
- Working on authorization? → [Authorization.md](Authorization.md)
- Writing tests? → [Testing.md](Testing.md)
- Comparing performance? → [Benchmarks.md](Benchmarks.md)
- Setting up Docker? → [Docker.md](Docker.md)

### For DevOps

- Docker setup → [Docker.md](Docker.md)
- CI pipeline (PHPUnit + PHPStan) → [`.github/workflows/ci.yml`](../.github/workflows/ci.yml)
- Log management → [Logging.md](Logging.md)
- Test documentation → [Testing.md](Testing.md)

## Documentation Structure

```
docs/
├── README.md                          # This file — documentation index
├── Patterns.md                        # Design patterns comparison and guide
├── Logging.md                         # Logging configuration and best practices
├── Authorization.md                   # Symfony Security authorization guide
├── Symfony-Security-Implementation.md # Security migration summary
├── Testing.md                         # Test suite documentation
├── Benchmarks.md                      # Performance benchmarking guide
└── Docker.md                          # Docker and containerization guide
```

## Contributing

When adding new documentation:

1. Place it in the `docs/` directory
2. Update this README with a link and description
3. Update the main [README.md](../README.md) if needed
4. Use clear markdown formatting
5. Include code examples where appropriate

## External Resources

### Symfony Documentation

- [Symfony Official Documentation](https://symfony.com/doc/current/index.html)
- [Symfony Logging](https://symfony.com/doc/current/logging.html)
- [Symfony Testing](https://symfony.com/doc/current/testing.html)
- [Symfony Security](https://symfony.com/doc/current/security.html)

### Design Patterns

- [Proxy Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/proxy)
- [Decorator Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/decorator)

### Testing & Analysis

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PHPStan Documentation](https://phpstan.org/)
- [PSR-3 Logger Interface](https://www.php-fig.org/psr/psr-3/)

---

Need help? Check the [main README](../README.md) or open an issue.
