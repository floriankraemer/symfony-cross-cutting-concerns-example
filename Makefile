.PHONY: help build up down restart shell test phpstan ci order-proxy order-decorator logs clean install

# Colors for output
BLUE := \033[0;34m
GREEN := \033[0;32m
YELLOW := \033[1;33m
NC := \033[0m # No Color

##@ General

help: ## Display this help message
	@echo "$(BLUE)Symfony Cross-Cutting Concerns - Make Commands$(NC)"
	@echo ""
	@awk 'BEGIN {FS = ":.*##"; printf "Usage:\n  make $(GREEN)<target>$(NC)\n"} /^[a-zA-Z_-]+:.*?##/ { printf "  $(GREEN)%-20s$(NC) %s\n", $$1, $$2 } /^##@/ { printf "\n$(YELLOW)%s$(NC)\n", substr($$0, 5) } ' $(MAKEFILE_LIST)

##@ Docker

build: ## Build Docker containers
	@echo "$(BLUE)Building Docker containers...$(NC)"
	docker-compose build

up: ## Start Docker containers
	@echo "$(BLUE)Starting Docker containers...$(NC)"
	docker-compose up -d
	@echo "$(GREEN)✓ Containers started$(NC)"

down: ## Stop Docker containers
	@echo "$(BLUE)Stopping Docker containers...$(NC)"
	docker-compose down
	@echo "$(GREEN)✓ Containers stopped$(NC)"

restart: down up ## Restart Docker containers

shell: ## Open a shell in the PHP container
	@echo "$(BLUE)Opening shell in PHP container...$(NC)"
	docker-compose exec php sh

##@ Application

install: ## Install dependencies
	@echo "$(BLUE)Installing dependencies...$(NC)"
	docker-compose exec php composer install
	@echo "$(GREEN)✓ Dependencies installed$(NC)"

order-proxy: ## Run order processing with Proxy pattern
	@echo "$(BLUE)Processing order with Proxy pattern...$(NC)"
	docker-compose exec php php bin/console app:process-order --pattern=proxy

order-decorator: ## Run order processing with Decorator pattern
	@echo "$(BLUE)Processing order with Decorator pattern...$(NC)"
	docker-compose exec php php bin/console app:process-order --pattern=decorator

order: ## Run order processing with custom options (usage: make order PATTERN=proxy ID=ORD-123)
	@echo "$(BLUE)Processing order...$(NC)"
	docker-compose exec php php bin/console app:process-order \
		--pattern=$(or $(PATTERN),decorator) \
		--order-id=$(or $(ID),ORD-$(shell date +%s))

##@ Testing

test: ## Run all tests
	@echo "$(BLUE)Running tests...$(NC)"
	docker-compose exec php php bin/phpunit

test-unit: ## Run unit tests only
	@echo "$(BLUE)Running unit tests...$(NC)"
	docker-compose exec php php bin/phpunit tests/Business/OrderServiceTest.php

test-proxy: ## Run proxy pattern tests
	@echo "$(BLUE)Running proxy pattern tests...$(NC)"
	docker-compose exec php php bin/phpunit tests/Business/OrderServiceProxyTest.php

test-decorator: ## Run decorator pattern tests
	@echo "$(BLUE)Running decorator pattern tests...$(NC)"
	docker-compose exec php php bin/phpunit tests/Business/OrderServiceLoggingDecoratorTest.php tests/Business/OrderServiceAuthorizationDecoratorTest.php

test-coverage: ## Run tests with coverage report
	@echo "$(BLUE)Running tests with coverage...$(NC)"
	docker-compose exec php php bin/phpunit --coverage-text

test-verbose: ## Run tests with verbose output
	@echo "$(BLUE)Running tests (verbose)...$(NC)"
	docker-compose exec php php bin/phpunit --testdox

phpstan: ## Run PHPStan static analysis
	@echo "$(BLUE)Running PHPStan...$(NC)"
	docker-compose exec php php bin/phpstan analyse

ci: install test phpstan ## Run full CI checks (install, tests, PHPStan)
	@echo "$(GREEN)✓ All CI checks passed$(NC)"

##@ Benchmarking

benchmark: ## Run performance benchmarks (Proxy vs Decorator)
	@echo "$(BLUE)Running performance benchmarks...$(NC)"
	docker-compose exec php vendor/bin/phpbench run --report=aggregate

benchmark-detailed: ## Run benchmarks with detailed output
	@echo "$(BLUE)Running detailed benchmarks...$(NC)"
	docker-compose exec php vendor/bin/phpbench run --report=default

benchmark-compare: ## Run benchmarks and store baseline for comparison
	@echo "$(BLUE)Running benchmarks and storing baseline...$(NC)"
	docker-compose exec php vendor/bin/phpbench run --report=aggregate --tag=baseline --store

benchmark-vs-baseline: ## Compare current performance against baseline
	@echo "$(BLUE)Comparing against baseline...$(NC)"
	docker-compose exec php vendor/bin/phpbench run --report=aggregate --ref=baseline

benchmark-memory: ## Run benchmarks focusing on memory usage
	@echo "$(BLUE)Running memory benchmarks...$(NC)"
	docker-compose exec php vendor/bin/phpbench run --report=aggregate --filter=Memory

##@ Logs

logs: ## View all logs
	@echo "$(BLUE)Viewing logs...$(NC)"
	@echo "\n$(YELLOW)=== Main Application Log ===$(NC)"
	@cat var/log/dev.log 2>/dev/null || echo "No logs yet"
	@echo "\n$(YELLOW)=== Proxy Pattern Log ===$(NC)"
	@cat var/log/proxy_pattern.log 2>/dev/null || echo "No logs yet"
	@echo "\n$(YELLOW)=== Decorator Pattern Log ===$(NC)"
	@cat var/log/decorator_pattern.log 2>/dev/null || echo "No logs yet"

logs-proxy: ## View proxy pattern logs
	@echo "$(BLUE)Proxy Pattern Logs:$(NC)"
	@cat var/log/proxy_pattern.log 2>/dev/null || echo "No logs yet"

logs-decorator: ## View decorator pattern logs
	@echo "$(BLUE)Decorator Pattern Logs:$(NC)"
	@cat var/log/decorator_pattern.log 2>/dev/null || echo "No logs yet"

logs-tail: ## Tail all pattern logs
	@echo "$(BLUE)Tailing logs (Ctrl+C to stop)...$(NC)"
	tail -f var/log/proxy_pattern.log var/log/decorator_pattern.log 2>/dev/null || echo "No logs yet"

logs-docker: ## View Docker container logs
	docker-compose logs -f php

##@ Maintenance

clean: ## Clean cache and logs
	@echo "$(BLUE)Cleaning cache and logs...$(NC)"
	docker-compose exec php rm -rf var/cache/* var/log/*.log
	@echo "$(GREEN)✓ Cache and logs cleaned$(NC)"

cache-clear: ## Clear Symfony cache
	@echo "$(BLUE)Clearing Symfony cache...$(NC)"
	docker-compose exec php php bin/console cache:clear
	@echo "$(GREEN)✓ Cache cleared$(NC)"

##@ Quick Start

demo: up ## Run complete demo (starts containers and runs both patterns)
	@echo "$(BLUE)Running complete demo...$(NC)"
	@echo "\n$(YELLOW)1. Running with Proxy pattern:$(NC)"
	@$(MAKE) order-proxy
	@echo "\n$(YELLOW)2. Running with Decorator pattern:$(NC)"
	@$(MAKE) order-decorator
	@echo "\n$(YELLOW)3. Running tests:$(NC)"
	@$(MAKE) test-verbose
	@echo "\n$(GREEN)✓ Demo complete! Check the logs above.$(NC)"

quick-start: build up install demo ## Complete setup and demo

##@ Host (without Docker)

host-install: ## Install dependencies on host
	composer install

host-test: ## Run tests on host
	php bin/phpunit

host-order: ## Run order command on host (usage: make host-order PATTERN=proxy)
	php bin/console app:process-order --pattern=$(or $(PATTERN),decorator)

host-benchmark: ## Run benchmarks on host
	vendor/bin/phpbench run --report=aggregate

