# Performance Benchmarks

This document explains how to run and interpret the PHPBench benchmarks that compare Proxy vs Decorator pattern performance.

## Overview

The benchmark suite lives in [`benchmarks/PatternComparisonBench.php`](../benchmarks/PatternComparisonBench.php) and measures:

- **Proxy pattern** — authorization, logging, and validation in a single class
- **Decorator pattern** — chained decorators (Authorization → Logging)
- **Execution time** across small, medium, and large orders
- **Memory usage** for each pattern

## Prerequisites

- Docker containers running (`make up`)
- Dependencies installed (`make install`)

## Running Benchmarks

### Using Make (recommended)

```bash
# Aggregate report (Proxy vs Decorator summary)
make benchmark

# Detailed per-benchmark output
make benchmark-detailed

# Store a baseline for later comparison
make benchmark-compare

# Compare current run against stored baseline
make benchmark-vs-baseline

# Memory-focused benchmarks only
make benchmark-memory
```

### Using Docker directly

```bash
docker-compose exec php vendor/bin/phpbench run benchmarks --report=aggregate
docker-compose exec php vendor/bin/phpbench run benchmarks --report=default
```

### On the host (without Docker)

```bash
make host-benchmark
# or: vendor/bin/phpbench run benchmarks --report=aggregate
```

## What Gets Benchmarked

| Benchmark | Description |
|-----------|-------------|
| Proxy (small/medium/large order) | Full proxy with auth, logging, validation |
| Decorator chain (small/medium/large order) | Authorization decorator → Logging decorator |
| Memory benchmarks | Peak memory per pattern |

Authorization is mocked to always grant access so benchmarks measure pattern overhead, not security logic.

## Interpreting Results

Typical findings from this project:

- **Proxy is ~15–30% faster** — single object, no decorator chain overhead
- **Both patterns are memory-efficient** — negligible difference for typical order sizes
- **Decorator offers more flexibility** — easier to add/remove concerns at the cost of slight overhead

Use `make benchmark-detailed` for per-iteration timings and `make benchmark-memory` when memory is a concern.

## CI/CD Integration

Benchmarks are not part of the default CI pipeline (see [`.github/workflows/ci.yml`](../.github/workflows/ci.yml)), which runs PHPUnit and PHPStan only. To add benchmarks to CI, extend the workflow:

```yaml
- name: PHPBench
  run: docker compose exec -T php vendor/bin/phpbench run benchmarks --report=aggregate
```

## Further Reading

- [PHPBench Documentation](https://phpbench.readthedocs.io/)
- [Patterns.md](Patterns.md) — design pattern comparison
- [Docker.md](Docker.md) — container setup
