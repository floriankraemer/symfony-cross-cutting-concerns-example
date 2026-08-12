<?php

declare(strict_types=1);

namespace App\Presentation\Command;

use App\Application\Orders\Decorators\OrderInputValidationDecorator;
use App\Application\Orders\Decorators\OrderServiceAuthorizationDecorator;
use App\Application\Orders\Decorators\OrderServiceLoggingDecorator;
use App\Application\Orders\OrderService;
use App\Application\Orders\OrderServiceInterface;
use App\Application\Orders\OrderServiceProxy;
use App\Infrastructure\UserAuthenticationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[AsCommand(
    name: 'app:process-order',
    description: 'Process an order using either Proxy or Decorator pattern'
)]
class ProcessOrderCommand extends Command
{
    public function __construct(
        private readonly LoggerInterface $proxyLogger,
        private readonly LoggerInterface $decoratorLogger,
        private readonly LoggerInterface $authorizationLogger,
        private readonly LoggerInterface $mainLogger,
        private readonly UserAuthenticationService $userAuthService,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'pattern',
                'p',
                InputOption::VALUE_REQUIRED,
                'Which pattern to use: "proxy" or "decorator"',
                'decorator'
            )
            ->addOption(
                'order-id',
                'o',
                InputOption::VALUE_REQUIRED,
                'Order ID to process',
                'ORD-' . uniqid()
            )
            ->addOption(
                'user-id',
                'u',
                InputOption::VALUE_REQUIRED,
                'User ID for authorization (default: user-123, also allowed: admin)',
                'user-123'
            )
            ->setHelp(
                <<<'HELP'
This command demonstrates two different approaches to implementing cross-cutting concerns:

<info>Proxy Pattern:</info>
  - Controls access to the real service
  - Can implement lazy loading
  - Adds authorization and validation
  - Creates the real service internally

  Usage: <comment>php bin/console app:process-order --pattern=proxy --user-id=user-123</comment>

<info>Decorator Pattern:</info>
  - Wraps an existing service instance
  - Enhances behavior without modifying the original
  - Can be chained with multiple decorators (Authorization → Validation → Logging)
  - More flexible composition

  Usage: <comment>php bin/console app:process-order --pattern=decorator --user-id=admin</comment>

Both patterns add authorization, logging, validation, and monitoring.

<info>Authorization:</info>
  Allowed users: user-123, admin
  Try with unauthorized user: <comment>--user-id=hacker</comment> (will fail)
HELP
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $pattern = strtolower($input->getOption('pattern'));
        $orderId = $input->getOption('order-id');
        $userId = $input->getOption('user-id');

        // Log command execution
        $this->mainLogger->info('Order processing command started', [
            'pattern' => $pattern,
            'orderId' => $orderId,
            'userId' => $userId,
        ]);

        // Sample order data
        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $io->title('Order Processing with Cross-Cutting Concerns');
        $io->section("Using: {$pattern} pattern");

        // Choose the pattern based on user input
        $this->mainLogger->debug("Initializing {$pattern} pattern service");
        $service = match ($pattern) {
            'proxy' => $this->createProxyService(),
            'decorator' => $this->createDecoratorService(),
            default => throw new \InvalidArgumentException(
                "Invalid pattern '{$pattern}'. Use 'proxy' or 'decorator'."
            ),
        };

        try {
            $io->text("Processing order: <info>{$orderId}</info>");
            $io->text("User: <info>{$userId}</info>");
            $io->newLine();

            // Display items
            $io->section('Order Items:');
            $tableRows = [];
            foreach ($items as $item) {
                $tableRows[] = [
                    $item['name'],
                    '$' . number_format($item['price'], 2),
                    $item['quantity'],
                    '$' . number_format($item['price'] * $item['quantity'], 2),
                ];
            }
            $io->table(
                ['Product', 'Price', 'Quantity', 'Subtotal'],
                $tableRows
            );

            // Process the order
            $result = $service->processOrder($orderId, $items, $userId);

            // Display results
            $io->newLine();
            $io->success('Order processed successfully!');
            $io->definitionList(
                ['Order ID' => $result['orderId']],
                ['User ID' => $result['userId']],
                ['Status' => $result['status']],
                ['Total' => '$' . number_format($result['total'], 2)],
                ['Timestamp' => $result['timestamp']],
                ['Execution Time' => array_key_exists('executionTime', $result)
                    ? round($result['executionTime'] * 1000, 2) . 'ms'
                    : 'N/A'
                ],
                ['Pattern Used' => ucfirst($pattern)],
                ['Validation' => array_key_exists('validationDecoratorApplied', $result) ? 'Applied' : 'N/A'],
                ['Authorization' => array_key_exists('authorizationDecoratorApplied', $result) ? 'Applied' : 'N/A'],
                ['Logging' => array_key_exists('loggingDecoratorApplied', $result) ? 'Applied' : 'N/A']
            );

            $io->newLine();
            $io->note(sprintf(
                "Check the logs to see how the %s pattern adds cross-cutting concerns:\n"
                . "- Authorization checks (user access control)\n"
                . "- Logging before and after processing\n"
                . "- Validation of input data\n"
                . "- Performance monitoring\n"
                . "- Error handling\n"
                . "\n"
                . "Log locations:\n"
                . "- Main logs: var/log/dev.log\n"
                . "- Proxy pattern: var/log/proxy_pattern.log\n"
                . "- Decorator pattern: var/log/decorator_pattern.log\n"
                . "- Authorization: var/log/authorization.log",
                ucfirst($pattern)
            ));

            $this->mainLogger->info('Order processing command completed successfully', [
                'pattern' => $pattern,
                'orderId' => $orderId,
            ]);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->mainLogger->error('Order processing command failed', [
                'pattern' => $pattern,
                'orderId' => $orderId,
                'error' => $e->getMessage(),
            ]);

            $io->error([
                'Order processing failed!',
                'Error: ' . $e->getMessage(),
            ]);

            return Command::FAILURE;
        }
    }

    private function createProxyService(): OrderServiceInterface
    {
        // Proxy pattern: Creates the real service internally (lazy loading)

        // Uses Symfony Security for authorization, just like the decorator
        // Using dedicated proxy_pattern logger channel
        return new OrderServiceProxy(
            $this->proxyLogger,
            $this->authorizationChecker,
            $this->userAuthService
        );
    }

    private function createDecoratorService(): OrderServiceInterface
    {
        // Decorator pattern: Chain multiple decorators
        // Order: Authorization → Validation → Logging → Business Logic

        // 1. Base service (core business logic)
        $baseService = new OrderService();

        // 2. Logging decorator (logging and monitoring layer)
        $loggedService = new OrderServiceLoggingDecorator(
            $baseService,
            $this->decoratorLogger
        );

        // 3. Validation decorator (input validation layer)
        $validatedService = new OrderInputValidationDecorator(
            $loggedService,
            $this->mainLogger
        );

        // 4. Authorization decorator (security layer) - outermost layer - uses Symfony Security
        return new OrderServiceAuthorizationDecorator(
            $validatedService,
            $this->authorizationChecker,
            $this->userAuthService,
            $this->authorizationLogger
        );
    }
}
