# Documentation

Welcome to the Symfony Cross-Cutting Concerns documentation!

## Available Documentation

### 📚 Core Concepts

**[PATTERNS.md](PATTERNS.md)** - Design Patterns Guide
- Comprehensive comparison of Proxy vs Decorator patterns
- When to use each pattern
- Code examples and use cases
- Key differences and trade-offs
- Symfony integration examples

### 📝 Implementation Guides

**[LOGGING.md](LOGGING.md)** - Logging Configuration
- Monolog setup and configuration
- Multiple logging channels
- Separate log files for each pattern
- Structured logging best practices
- Production vs development configuration

**[TESTING.md](TESTING.md)** - Testing Guide
- Complete test suite documentation (27 tests, 89 assertions)
- Unit testing strategies
- Integration testing with mocks
- PHPUnit 12 modern patterns
- CI/CD integration examples

**[BENCHMARKS.md](BENCHMARKS.md)** - Performance Benchmarks
- PHPBench setup and usage
- Proxy vs Decorator performance comparison
- Execution time and memory analysis
- Real-world performance insights
- CI/CD benchmark integration

**[DOCKER.md](DOCKER.md)** - Docker Setup
- Docker and Docker Compose configuration
- Makefile commands reference
- Development workflow
- CI/CD integration
- Troubleshooting guide

## Quick Links

### Getting Started
1. Read [../README.md](../README.md) for project overview
2. Check [DOCKER.md](DOCKER.md) for setup instructions
3. Review [PATTERNS.md](PATTERNS.md) to understand the design patterns

### For Developers
- Want to understand the patterns? → [PATTERNS.md](PATTERNS.md)
- Need to configure logging? → [LOGGING.md](LOGGING.md)
- Writing tests? → [TESTING.md](TESTING.md)
- Comparing performance? → [BENCHMARKS.md](BENCHMARKS.md)
- Setting up Docker? → [DOCKER.md](DOCKER.md)

### For DevOps
- Docker setup → [DOCKER.md](DOCKER.md)
- Log management → [LOGGING.md](LOGGING.md)
- CI/CD pipelines → [TESTING.md](TESTING.md) and [DOCKER.md](DOCKER.md)

## Documentation Structure

```
docs/
├── README.md       # This file - Documentation index
├── PATTERNS.md     # Design patterns comparison and guide
├── LOGGING.md      # Logging configuration and best practices  
├── TESTING.md      # Test suite documentation
├── BENCHMARKS.md   # Performance benchmarking guide
└── DOCKER.md       # Docker and containerization guide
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

### Design Patterns
- [Proxy Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/proxy)
- [Decorator Pattern - Refactoring Guru](https://refactoring.guru/design-patterns/decorator)

### Testing
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PSR-3 Logger Interface](https://www.php-fig.org/psr/psr-3/)

---

📖 **Need help?** Check the [main README](../README.md) or open an issue.

