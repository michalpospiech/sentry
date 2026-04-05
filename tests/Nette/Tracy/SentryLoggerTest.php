<?php declare(strict_types=1);

namespace eSportsCZ\Sentry\Tests\Nette\Tracy;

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
use Tester\Assert;
use Tester\TestCase;
use Tracy\ILogger;

require __DIR__ . '/../../bootstrap.php';

class SentryLoggerTest extends TestCase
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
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

		Assert::count(1, $hub->exceptions);
		Assert::same($exception, $hub->exceptions[0]);
		Assert::count(0, $hub->messages);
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::WARNING]);
		$logger->log('msg', ILogger::WARNING);

		Assert::count(1, $hub->messages);
		Assert::same('msg', $hub->messages[0][0]);
		Assert::same((string) Severity::warning(), (string) $hub->messages[0][1]);
	}

	public function testSeverityMapping(): void
	{
		/** @var array<string, string> */
		$map = [
			ILogger::DEBUG     => (string) Severity::debug(),
			ILogger::INFO      => (string) Severity::info(),
			ILogger::WARNING   => (string) Severity::warning(),
			ILogger::ERROR     => (string) Severity::error(),
			ILogger::EXCEPTION => (string) Severity::fatal(),
			ILogger::CRITICAL  => (string) Severity::fatal(),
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
				public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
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
				Assert::count(1, $hub->exceptions);
			} else {
				$logger->log('test message', $tracyLevel);
				Assert::count(1, $hub->messages, "Expected 1 message for level {$tracyLevel}");
				Assert::same($expectedSeverity, (string) $hub->messages[0][1], "Severity mismatch for level {$tracyLevel}");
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		// Only 'error' in captureLevels - WARNING must be silently dropped
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$logger->log('msg', ILogger::WARNING);

		Assert::count(0, $hub->messages);
		Assert::count(0, $hub->exceptions);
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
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
		Assert::count(0, $hub->messages);

		// Exceptions are still forwarded even when captureMessages=false
		$exception = new \RuntimeException('err');
		$logger->log($exception, ILogger::EXCEPTION);
		Assert::count(1, $hub->exceptions);
	}

	public function testCapturedEventsEmptyByDefault(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		Assert::same([], $logger->getCapturedEvents());
	}

	public function testCapturedEventsTrackingForException(): void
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::EXCEPTION]);
		$logger->log(new \RuntimeException('test error'), ILogger::EXCEPTION);

		$events = $logger->getCapturedEvents();
		Assert::count(1, $events);
		Assert::same('exception', $events[0]['type']);
		Assert::same('RuntimeException: test error', $events[0]['value']);
		Assert::same(ILogger::EXCEPTION, $events[0]['level']);
		Assert::true(isset($events[0]['time']));
	}

	public function testCapturedEventsTrackingForMessage(): void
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::WARNING]);
		$logger->log('warning message', ILogger::WARNING);

		$events = $logger->getCapturedEvents();
		Assert::count(1, $events);
		Assert::same('message', $events[0]['type']);
		Assert::same('warning message', $events[0]['value']);
		Assert::same(ILogger::WARNING, $events[0]['level']);
	}

	public function testCapturedEventsNotRecordedForFilteredLevel(): void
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$logger->log('msg', ILogger::WARNING);

		Assert::same([], $logger->getCapturedEvents());
	}

	public function testCapturedEventsNotRecordedWhenHubThrows(): void
	{
		$throwingHub = new class implements HubInterface {
			public function captureException(\Throwable $exception, ?EventHint $hint = null): ?EventId
			{
				throw new \RuntimeException('Hub failure');
			}

			public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
			{
				throw new \RuntimeException('Hub failure');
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($throwingHub);

		$logger = new SentryLogger(true, [ILogger::EXCEPTION, ILogger::WARNING]);
		$logger->log(new \RuntimeException('err'), ILogger::EXCEPTION);
		$logger->log('msg', ILogger::WARNING);

		Assert::same([], $logger->getCapturedEvents());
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
			public function captureCheckIn(string $slug, CheckInStatus $status, $duration = null, ?MonitorConfig $monitorConfig = null, ?string $checkInId = null): ?string { return null; }
			public function getIntegration(string $className): ?IntegrationInterface { return null; }
			public function startTransaction(TransactionContext $context, array $customSamplingContext = []): Transaction { throw new \LogicException('Not implemented'); }
			public function getTransaction(): ?Transaction { return null; }
			public function getSpan(): ?Span { return null; }
			public function setSpan(?Span $span): HubInterface { return $this; }
		};

		SentrySdk::setCurrentHub($throwingHub);

		$logger = new SentryLogger(true, [ILogger::EXCEPTION, ILogger::WARNING]);

		// SentryLogger must never propagate hub exceptions - it must swallow them
		$result = $logger->log(new \RuntimeException('err'), ILogger::EXCEPTION);
		Assert::null($result);

		$result2 = $logger->log('message', ILogger::WARNING);
		Assert::null($result2);
	}

}

(new SentryLoggerTest())->run();
