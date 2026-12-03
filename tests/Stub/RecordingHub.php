<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Stub;

use Sentry\Breadcrumb;
use Sentry\CheckInStatus;
use Sentry\ClientInterface;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\EventId;
use Sentry\Integration\IntegrationInterface;
use Sentry\MonitorConfig;
use Sentry\Severity;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Sentry\Tracing\Span;
use Sentry\Tracing\Transaction;
use Sentry\Tracing\TransactionContext;
use Throwable;

/**
 * HubInterface stub that records captureException/captureMessage calls.
 */
final class RecordingHub implements HubInterface
{

	/** @var list<Throwable> */
	public array $exceptions = [];

	/** @var list<array{string, Severity|null}> */
	public array $messages = [];

	public function captureException(Throwable $exception, ?EventHint $hint = null): ?EventId
	{
		$this->exceptions[] = $exception;

		return null;
	}

	public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
	{
		$this->messages[] = [$message, $level];

		return null;
	}

	public function getClient(): ?ClientInterface
	{
		return null;
	}

	public function getLastEventId(): ?EventId
	{
		return null;
	}

	public function pushScope(): Scope
	{
		return new Scope();
	}

	public function popScope(): bool
	{
		return true;
	}

	public function withScope(callable $callback): mixed
	{
		return $callback(new Scope());
	}

	public function configureScope(callable $callback): void
	{
	}

	public function bindClient(ClientInterface $client): void
	{
	}

	public function captureEvent(Event $event, ?EventHint $hint = null): ?EventId
	{
		return null;
	}

	public function captureLastError(?EventHint $hint = null): ?EventId
	{
		return null;
	}

	public function addBreadcrumb(Breadcrumb $breadcrumb): bool
	{
		return true;
	}

	public function captureCheckIn(
		string $slug,
		CheckInStatus $status,
		$duration = null,
		?MonitorConfig $monitorConfig = null,
		?string $checkInId = null,
	): ?string
	{
		return null;
	}

	public function getIntegration(string $className): ?IntegrationInterface
	{
		return null;
	}

	public function startTransaction(
		TransactionContext $context,
		array $customSamplingContext = [],
	): Transaction
	{
		throw new \LogicException('Not implemented');
	}

	public function getTransaction(): ?Transaction
	{
		return null;
	}

	public function getSpan(): ?Span
	{
		return null;
	}

	public function setSpan(?Span $span): HubInterface
	{
		return $this;
	}

}
