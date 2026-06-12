# Docker Setup Guide

This guide explains how to run the Symfony Cross-Cutting Concerns application using Docker.

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) (20.10+)
- [Docker Compose](https://docs.docker.com/compose/install/) (1.29+)
- Make (optional, for convenience commands)

## Quick Start

### Option 1: Using Make (Recommended)

```bash
# Complete setup and demo
make quick-start
```

This single command will:
1. Build the Docker image
2. Start containers
3. Install dependencies
4. Run demos with both patterns
5. Execute tests

### Option 2: Step by Step

```bash
# 1. Build the Docker image
make build
# or: docker-compose build

# 2. Start containers
make up
# or: docker-compose up -d

# 3. Install dependencies
make install
# or: docker-compose exec php composer install

# 4. Run the application
make order-decorator
# or: docker-compose exec php php bin/console app:process-order --pattern=decorator
```

## Makefile Commands

The project includes a comprehensive Makefile with convenient commands. View all available commands:

```bash
make help
```

### Docker Management

```bash
make build          # Build Docker containers
make up             # Start containers
make down           # Stop containers
make restart        # Restart containers
make shell          # Open shell in PHP container
```

### Running the Application

```bash
# Run with Proxy pattern
make order-proxy

# Run with Decorator pattern
make order-decorator

# Run with custom options
make order PATTERN=proxy ID=ORD-12345

# Run help
docker-compose exec php php bin/console app:process-order --help
```

### Testing & Quality

```bash
make test                  # Run all tests
make test-unit            # Run unit tests only
make test-proxy           # Run proxy pattern tests
make test-decorator       # Run decorator pattern tests
make test-verbose         # Run with detailed output
make test-coverage        # Run with coverage report (requires Xdebug)
make phpstan              # Run PHPStan static analysis
make ci                   # Full CI check (install + test + phpstan)
```

### Viewing Logs

```bash
make logs                 # View all application logs
make logs-proxy           # View proxy pattern logs only
make logs-decorator       # View decorator pattern logs only
make logs-tail           # Tail logs in real-time (Ctrl+C to stop)
make logs-docker         # View Docker container logs
```

### Maintenance

```bash
make clean               # Clean cache and logs
make cache-clear         # Clear Symfony cache
make install            # Reinstall dependencies
```

### Demo

```bash
make demo               # Run complete demo (both patterns + tests)
```

## Docker Architecture

### Dockerfile

The Dockerfile creates a lightweight PHP 8.5 Alpine Linux image with:

- **Base Image:** `php:8.5-cli-alpine`
- **PHP Extensions:** PDO, OPcache
- **Tools:** Git, Composer, Make
- **Working Directory:** `/app`

### docker-compose.yml

The compose file defines:

- **Service Name:** `php`
- **Container Name:** `symfony-cross-cutting-concerns`
- **Volumes:** 
  - Application code mounted at `/app`
  - Persistent logs in `./var`
- **Environment:**
  - `APP_ENV=dev`
  - `APP_DEBUG=1`

## Volume Mapping

```
Host                    →  Container
./                      →  /app
./var                   →  /app/var (logs persist on host)
```

This means:
- Code changes on your host are immediately reflected in the container
- Logs are written to your host's `var/` directory
- No need to rebuild after code changes

## Common Tasks

### Execute Any Console Command

```bash
docker-compose exec php php bin/console [command]
```

### Execute Custom PHP Script

```bash
docker-compose exec php php your-script.php
```

### Install Additional Packages

```bash
docker-compose exec php composer require [package-name]
```

### Run Composer Commands

```bash
docker-compose exec php composer update
docker-compose exec php composer dump-autoload
```

### Access Container Shell

```bash
make shell
# or
docker-compose exec php sh
```

Inside the container:
```bash
# You're now in /app directory
ls -la
php bin/console list
php bin/phpunit
```

## Working Without Make

If you prefer not to use Make, here are the equivalent Docker Compose commands:

```bash
# Build
docker-compose build

# Start containers
docker-compose up -d

# Install dependencies
docker-compose exec php composer install

# Run order processing
docker-compose exec php php bin/console app:process-order --pattern=decorator

# Run tests
docker-compose exec php php bin/phpunit

# View logs
cat var/log/decorator_pattern.log

# Stop containers
docker-compose down

# Shell access
docker-compose exec php sh
```

## Host-Only Commands

If you prefer to run directly on your host machine without Docker:

```bash
make host-install        # Install dependencies
make host-test           # Run tests
make host-order          # Run order processing
```

Or directly:
```bash
composer install
php bin/phpunit
php bin/console app:process-order --pattern=decorator
```

## Troubleshooting

### Container Won't Start

```bash
# Check container status
docker-compose ps

# View container logs
docker-compose logs php

# Rebuild from scratch
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

### Permission Issues

```bash
# Fix permissions on var/ directory
chmod -R 777 var/

# Or from inside container
docker-compose exec php chmod -R 777 var/
```

### Port Conflicts

The default configuration doesn't expose any ports, so there should be no conflicts.

### Dependencies Not Installing

```bash
# Clear composer cache and reinstall
docker-compose exec php rm -rf vendor/
docker-compose exec php composer clear-cache
docker-compose exec php composer install
```

### Make Command Not Found

If `make` is not installed on your system:

**Ubuntu/Debian:**
```bash
sudo apt-get install make
```

**macOS:**
```bash
xcode-select --install
```

**Windows:**
- Use WSL2 with Ubuntu
- Or use Docker Compose commands directly

## Performance Optimization

### For Development

The default setup uses volume mounts for instant code updates. This is perfect for development but may be slower on some systems.

### For Production

Modify the Dockerfile to copy code instead of using volumes:

```dockerfile
# Remove volume mount from docker-compose.yml
# Code is already copied in the Dockerfile
```

## CI/CD Integration

### GitHub Actions

See [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) for the full pipeline. It runs PHPUnit and PHPStan inside the PHP container:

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

### GitLab CI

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

## Advanced Usage

### Multiple Environments

Create environment-specific compose files:

```bash
# docker-compose.prod.yml
# docker-compose.test.yml

docker-compose -f docker-compose.yml -f docker-compose.prod.yml up
```

### Custom PHP Configuration

Add a `php.ini` file and mount it:

```yaml
volumes:
  - ./php.ini:/usr/local/etc/php/php.ini
```

### Debugging with Xdebug

Add to Dockerfile:
```dockerfile
RUN pecl install xdebug && docker-php-ext-enable xdebug
```

Configure in `docker-compose.yml`:
```yaml
environment:
  - XDEBUG_MODE=coverage,debug
  - XDEBUG_CONFIG=client_host=host.docker.internal
```

## Cleaning Up

```bash
# Stop and remove containers
docker-compose down

# Remove containers and volumes
docker-compose down -v

# Remove everything including images
docker-compose down -v --rmi all

# Clean all Docker resources (careful!)
docker system prune -a
```

## Best Practices

1. **Always use `make help`** to see available commands
2. **Keep containers running** during development with `make up`
3. **Use `make shell`** for interactive work
4. **Check logs** after running commands with `make logs`
5. **Run tests** before committing with `make test`
6. **Clean up** periodically with `make clean`

## Resource Requirements

- **Disk Space:** ~500MB for image + dependencies
- **RAM:** ~256MB minimum
- **CPU:** Any modern CPU (minimal requirements)

## Summary

The Docker setup provides:
- ✅ Consistent environment across all machines
- ✅ No need to install PHP/Composer locally
- ✅ Easy setup with single commands
- ✅ Convenient Makefile commands
- ✅ Instant code updates (volume mounts)
- ✅ Isolated dependencies
- ✅ CI/CD ready

For a complete workflow example, run:
```bash
make quick-start
```

This will demonstrate the entire application in less than a minute!

