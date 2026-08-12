<?php

declare(strict_types=1);

namespace App\Benchmarks;

use App\Application\Orders\Decorators\OrderServiceAuthorizationDecorator;
use App\Application\Orders\Decorators\OrderServiceLoggingDecorator;
use App\Application\Orders\OrderService;
use App\Application\Orders\OrderServiceProxy;
use App\Infrastructure\UserAuthenticationService;
use PhpBench\Attributes as Bench;
use Psr\Log\NullLogger;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Benchmark comparing Proxy vs Decorator pattern performance
 *
 * This benchmark compares:
 * - Proxy Pattern: Authorization + Logging + Validation (all-in-one)
 * - Decorator Pattern: Full chain (Authorization Decorator → Logging Decorator)
 * - Execution time
 * - Memory usage
 * - Overhead of each pattern
 *
 * Run with: php bin/phpbench run --report=aggregate
 */
class PatternComparisonBench
{
    private array $smallOrder;
    private array $mediumOrder;
    private array $largeOrder;
    private NullLogger $logger;
    private AuthorizationCheckerInterface $authChecker;
    private UserAuthenticationService $userAuthService;

    public function __construct()
    {
        $this->logger = new NullLogger();

        // Mock AuthorizationChecker that always grants access (for benchmarking)
        $this->authChecker = new class implements AuthorizationCheckerInterface {
            public function isGranted(
                mixed $attribute,
                mixed $subject = null,
                ?AccessDecision $accessDecision = null
            ): bool {
                return true; // Always authorized for benchmarking
            }
        };

        // Mock UserAuthenticationService (no-op for benchmarking)
        $this->userAuthService = new class extends UserAuthenticationService {
            public function __construct()
            {
            }
            public function authenticateUser(string $userId, array $roles = []): void
            {
            }
            public function getCurrentUserId(): ?string
            {
                return 'user-123';
            }
        };

        // Small order: 3 items
        $this->smallOrder = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        // Medium order: 10 items
        $this->mediumOrder = [];
        for ($i = 0; $i < 10; $i++) {
            $this->mediumOrder[] = [
                'name' => 'Product ' . $i,
                'price' => rand(10, 100) + (rand(0, 99) / 100),
                'quantity' => rand(1, 5),
            ];
        }

        // Large order: 50 items
        $this->largeOrder = [];
        for ($i = 0; $i < 50; $i++) {
            $this->largeOrder[] = [
                'name' => 'Product ' . $i,
                'price' => rand(10, 100) + (rand(0, 99) / 100),
                'quantity' => rand(1, 10),
            ];
        }
    }

    /**
     * Baseline: Process order without any pattern (pure OrderService)
     */
    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    #[Bench\OutputMode('throughput')]
    public function benchBaselineSmall(): void
    {
        $service = new OrderService();
        $service->processOrder('BENCH-001', $this->smallOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchBaselineMedium(): void
    {
        $service = new OrderService();
        $service->processOrder('BENCH-002', $this->mediumOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchBaselineLarge(): void
    {
        $service = new OrderService();
        $service->processOrder('BENCH-003', $this->largeOrder, 'user-123');
    }

    /**
     * Proxy Pattern: Measure overhead of proxy with lazy loading
     */
    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchProxySmall(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authChecker, $this->userAuthService);
        $proxy->processOrder('BENCH-004', $this->smallOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchProxyMedium(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authChecker, $this->userAuthService);
        $proxy->processOrder('BENCH-005', $this->mediumOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchProxyLarge(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authChecker, $this->userAuthService);
        $proxy->processOrder('BENCH-006', $this->largeOrder, 'user-123');
    }

    /**
     * Decorator Pattern: Measure overhead of full decorator chain (Authorization → Logging)
     * This matches the functionality of the Proxy pattern (authorization + logging + validation)
     */
    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchDecoratorChainSmall(): void
    {
        $service = new OrderService();
        $authDecorator = new OrderServiceAuthorizationDecorator(
            $service,
            $this->authChecker,
            $this->userAuthService,
            $this->logger
        );
        $loggingDecorator = new OrderServiceLoggingDecorator($authDecorator, $this->logger);
        $loggingDecorator->processOrder('BENCH-007', $this->smallOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchDecoratorChainMedium(): void
    {
        $service = new OrderService();
        $authDecorator = new OrderServiceAuthorizationDecorator(
            $service,
            $this->authChecker,
            $this->userAuthService,
            $this->logger
        );
        $loggingDecorator = new OrderServiceLoggingDecorator($authDecorator, $this->logger);
        $loggingDecorator->processOrder('BENCH-008', $this->mediumOrder, 'user-123');
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(1000)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchDecoratorChainLarge(): void
    {
        $service = new OrderService();
        $authDecorator = new OrderServiceAuthorizationDecorator(
            $service,
            $this->authChecker,
            $this->userAuthService,
            $this->logger
        );
        $loggingDecorator = new OrderServiceLoggingDecorator($authDecorator, $this->logger);
        $loggingDecorator->processOrder('BENCH-009', $this->largeOrder, 'user-123');
    }

    /**
     * Memory Usage Comparison: Measure memory footprint
     */
    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(100)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchMemoryBaseline(): void
    {
        $service = new OrderService();
        for ($i = 0; $i < 10; $i++) {
            $service->processOrder('MEM-' . $i, $this->mediumOrder, 'user-123');
        }
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(100)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchMemoryProxy(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authChecker, $this->userAuthService);
        for ($i = 0; $i < 10; $i++) {
            $proxy->processOrder('MEM-' . $i, $this->mediumOrder, 'user-123');
        }
    }

    #[Bench\BeforeMethods('setUp')]
    #[Bench\Revs(100)]
    #[Bench\Iterations(5)]
    #[Bench\OutputTimeUnit('microseconds', precision: 3)]
    public function benchMemoryDecoratorChain(): void
    {
        $service = new OrderService();
        $authDecorator = new OrderServiceAuthorizationDecorator(
            $service,
            $this->authChecker,
            $this->userAuthService,
            $this->logger
        );
        $loggingDecorator = new OrderServiceLoggingDecorator($authDecorator, $this->logger);
        for ($i = 0; $i < 10; $i++) {
            $loggingDecorator->processOrder('MEM-' . $i, $this->mediumOrder, 'user-123');
        }
    }

    public function setUp(): void
    {
        gc_collect_cycles();
    }
}
