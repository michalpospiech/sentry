<?php declare(strict_types=1);

use eSportsCZ\Sentry\Nette\Tracy\SentryLogger;
use Sentry\Breadcrumb;
use Sentry\CheckInStatus;
use Sentry\ClientInterface;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\EventId;
use Sentry\Integration\IntegrationInterface;
use Sentry\MonitorConfig;
use Sentry\Severity;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Sentry\Tracing\Span;
use Sentry\Tracing\Transaction;
use Sentry\Tracing\TransactionContext;
use Tracy\ILogger;

require __DIR__ . '/../../bootstrap.php';

class SentryLoggerTest extends Tester\TestCase
{

	private HubInterface $originalHub;

	protected function setUp(): void
	{
		$this->originalHub = SentrySdk::getCurrentHub();
	}

	protected function tearDown(): void
	{
		SentrySdk::setCurrentHub($this->originalHub);
	}

	public function testCaptureException(): void
	{
		$hub = new class implements HubInterface {
			/** @var list<\Throwable> */
			public array $exceptions = [];
			/** @var list<array{string, Severity|null}> */
			public array $messages = [];

			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				$this->exceptions[] = $exception;
				return null;
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				$this->messages[] = [$message, $level];
				return null;
			}

			public function getClient(): ?ClientInterface { return null; }
			public function getLastEventId(): ?EventId { return null; }
			public function pushScope(): Scope { return new Scope(); }
			public function popScope(): bool { return true; }
			public function withScope(callable $callback): mixed { return null; }
			public function configureScope(callable $callback): void {}
			public function bindClient(ClientInterface $client): void {}
			public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
			public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
			public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
			public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::EXCEPTION]);
		$exception = new \RuntimeException('x');
		$logger->log($exception, ILogger::EXCEPTION);

		Tester\Assert::count(1, $hub->exceptions);
		Tester\Assert::same($exception, $hub->exceptions[0]);
		Tester\Assert::count(0, $hub->messages);
	}

	public function testCaptureMessageWithSeverity(): void
	{
		$hub = new class implements HubInterface {
			/** @var list<\Throwable> */
			public array $exceptions = [];
			/** @var list<array{string, Severity|null}> */
			public array $messages = [];

			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				$this->exceptions[] = $exception;
				return null;
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				$this->messages[] = [$message, $level];
				return null;
			}

			public function getClient(): ?ClientInterface { return null; }
			public function getLastEventId(): ?EventId { return null; }
			public function pushScope(): Scope { return new Scope(); }
			public function popScope(): bool { return true; }
			public function withScope(callable $callback): mixed { return null; }
			public function configureScope(callable $callback): void {}
			public function bindClient(ClientInterface $client): void {}
			public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
			public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
			public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
			public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::WARNING]);
		$logger->log('msg', ILogger::WARNING);

		Tester\Assert::count(1, $hub->messages);
		Tester\Assert::same('msg', $hub->messages[0][0]);
		Tester\Assert::same((string) Severity::warning(), (string) $hub->messages[0][1]);
	}

	public function testSeverityMapping(): void
	{
		/** @var array<string, string> */
		$map = [
			ILogger::DEBUG     => Severity::DEBUG,
			ILogger::INFO      => Severity::INFO,
			ILogger::WARNING   => Severity::WARNING,
			ILogger::ERROR     => Severity::ERROR,
			ILogger::EXCEPTION => Severity::FATAL,
			ILogger::CRITICAL  => Severity::FATAL,
		];

		foreach ($map as $tracyLevel => $expectedSeverity) {
			$hub = new class implements HubInterface {
				/** @var list<\Throwable> */
				public array $exceptions = [];
				/** @var list<array{string, Severity|null}> */
				public array $messages = [];

				public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
				{
					$this->exceptions[] = $exception;
					return null;
				}

				public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
				{
					$this->messages[] = [$message, $level];
					return null;
				}

				public function getClient(): ?ClientInterface { return null; }
				public function getLastEventId(): ?EventId { return null; }
				public function pushScope(): Scope { return new Scope(); }
				public function popScope(): bool { return true; }
				public function withScope(callable $callback): mixed { return null; }
				public function configureScope(callable $callback): void {}
				public function bindClient(ClientInterface $client): void {}
				public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
				public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
				public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
				public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
				public function getIntegration(string $className): ?IntegrationInterface { return null; }
				public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
				public function getTransaction(): ?Transaction { return null; }
				public function getSpan(): ?Span { return null; }
				public function setSpan(?Span $span): HubInterface { return $this; }
			};

			SentrySdk::setCurrentHub($hub);
			$logger = new SentryLogger(true, [$tracyLevel]);

			if ($tracyLevel === ILogger::EXCEPTION) {
				// EXCEPTION level routes to captureException, not captureMessage
				$logger->log(new \RuntimeException('test'), $tracyLevel);
				Tester\Assert::count(1, $hub->exceptions);
			} else {
				$logger->log('test message', $tracyLevel);
				Tester\Assert::count(1, $hub->messages, "Expected 1 message for level {$tracyLevel}");
				Tester\Assert::same($expectedSeverity, (string) $hub->messages[0][1], "Severity mismatch for level {$tracyLevel}");
			}
		}
	}

	public function testCaptureLevelsFilter(): void
	{
		$hub = new class implements HubInterface {
			/** @var list<\Throwable> */
			public array $exceptions = [];
			/** @var list<array{string, Severity|null}> */
			public array $messages = [];

			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				$this->exceptions[] = $exception;
				return null;
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				$this->messages[] = [$message, $level];
				return null;
			}

			public function getClient(): ?ClientInterface { return null; }
			public function getLastEventId(): ?EventId { return null; }
			public function pushScope(): Scope { return new Scope(); }
			public function popScope(): bool { return true; }
			public function withScope(callable $callback): mixed { return null; }
			public function configureScope(callable $callback): void {}
			public function bindClient(ClientInterface $client): void {}
			public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
			public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
			public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
			public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		// Only 'error' in captureLevels — WARNING must be silently dropped
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$logger->log('msg', ILogger::WARNING);

		Tester\Assert::count(0, $hub->messages);
		Tester\Assert::count(0, $hub->exceptions);
	}

	public function testCaptureMessagesDisabled(): void
	{
		$hub = new class implements HubInterface {
			/** @var list<\Throwable> */
			public array $exceptions = [];
			/** @var list<array{string, Severity|null}> */
			public array $messages = [];

			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				$this->exceptions[] = $exception;
				return null;
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				$this->messages[] = [$message, $level];
				return null;
			}

			public function getClient(): ?ClientInterface { return null; }
			public function getLastEventId(): ?EventId { return null; }
			public function pushScope(): Scope { return new Scope(); }
			public function popScope(): bool { return true; }
			public function withScope(callable $callback): mixed { return null; }
			public function configureScope(callable $callback): void {}
			public function bindClient(ClientInterface $client): void {}
			public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
			public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
			public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
			public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		// captureMessages=false: string messages must NOT be forwarded
		$logger = new SentryLogger(false, [ILogger::WARNING, ILogger::EXCEPTION]);

		$logger->log('msg', ILogger::WARNING);
		Tester\Assert::count(0, $hub->messages);

		// Exceptions are still forwarded even when captureMessages=false
		$exception = new \RuntimeException('err');
		$logger->log($exception, ILogger::EXCEPTION);
		Tester\Assert::count(1, $hub->exceptions);
	}

	public function testErrorIsolation(): void
	{
		$throwingHub = new class implements HubInterface {
			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				throw new \RuntimeException('Hub internal failure');
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				throw new \RuntimeException('Hub internal failure');
			}

			public function getClient(): ?ClientInterface { return null; }
			public function getLastEventId(): ?EventId { return null; }
			public function pushScope(): Scope { return new Scope(); }
			public function popScope(): bool { return true; }
			public function withScope(callable $callback): mixed { return null; }
			public function configureScope(callable $callback): void {}
			public function bindClient(ClientInterface $client): void {}
			public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId { return null; }
			public function captureLastError(?EventHint $hint = null): ?EventId { return null; }
			public function addBreadcrumb(Breadcrumb $breadcrumb): bool { return true; }
			public function captureCheckIn(string $slug, CheckInStatus $status, int|float|null $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($throwingHub);

		$logger = new SentryLogger(true, [ILogger::EXCEPTION, ILogger::WARNING]);

		// SentryLogger must never propagate hub exceptions — it must swallow them
		$result = $logger->log(new \RuntimeException('err'), ILogger::EXCEPTION);
		Tester\Assert::null($result);

		$result2 = $logger->log('message', ILogger::WARNING);
		Tester\Assert::null($result2);
	}

}

(new SentryLoggerTest())->run();
