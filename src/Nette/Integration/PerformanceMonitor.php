<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette\Integration;

use Nette\Application\Application;
use Nette\Application\Request;
use Nette\Http\IRequest;
use Sentry\SentrySdk;
use Sentry\Tracing\SpanStatus;
use Sentry\Tracing\Transaction;
use Sentry\Tracing\TransactionSource;
use Throwable;
use function Sentry\continueTrace;
use function Sentry\startTransaction;

final class PerformanceMonitor
{

	private Transaction|null $transaction = null;

	public function __construct(private readonly IRequest $httpRequest)
	{
	}

	public function onRequest(Application $application, Request $request): void
	{
		try {
			$sentryTrace = $this->httpRequest->getHeader('sentry-trace') ?? '';
			$baggage = $this->httpRequest->getHeader('baggage') ?? '';

			$context = continueTrace($sentryTrace, $baggage);

			$presenterName = $request->getPresenterName();
			$action = $request->getParameters()['action'] ?? 'default';

			$context->setName($presenterName . ':' . $action);
			$context->setOp('http.server');
			$context->setSource(TransactionSource::route());

			$this->transaction = startTransaction($context);

			SentrySdk::getCurrentHub()->setSpan($this->transaction);
		} catch (Throwable) {
			// Never block the application
		}
	}

	public function onError(Application $application, Throwable $e): void
	{
		try {
			$this->transaction?->setStatus(SpanStatus::internalError());
		} catch (Throwable) {
			// Never block the application
		}
	}

	public function onShutdown(Application $application, Throwable|null $e = null): void
	{
		try {
			if ($this->transaction !== null) {
				if ($e !== null && $this->transaction->getStatus() === null) {
					$this->transaction->setStatus(SpanStatus::internalError());
				}

				$this->transaction->finish();
				SentrySdk::getCurrentHub()->setSpan(null);
				$this->transaction = null;
			}
		} catch (Throwable) {
			// Never block the application
		}
	}

}
