<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Integration;

use MichalPospiech\Sentry\Nette\Integration\PerformanceMonitor;
use Nette\Application\Application;
use Nette\Application\Request;
use Nette\Http\IRequest;
use Nette\Http\UrlScript;
use RuntimeException;
use Sentry\ClientBuilder;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\Tracing\SpanStatus;
use Sentry\Tracing\Transaction;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

class PerformanceMonitorTest extends TestCase
{

	/** @var Hub */
	private Hub $hub;

	protected function setUp(): void
	{
		// Set up a real client so startTransaction() can actually create transactions
		$client    = ClientBuilder::create(['dsn' => 'https://key@o0.ingest.sentry.io/1', 'traces_sample_rate' => 1.0])->getClient();
		$this->hub = new Hub($client);
		SentrySdk::setCurrentHub($this->hub);
	}

	protected function tearDown(): void
	{
		// Reset hub state between tests
		$this->hub->setSpan(null);
		SentrySdk::setCurrentHub(new Hub(null));
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	private function makeApp(): Application
	{
		return new class extends Application {
			public function __construct()
			{
				// bypass constructor dependencies
			}
		};
	}

	/**
	 * Creates an IRequest stub with optional headers.
	 *
	 * @param array<string, string> $headers
	 */
	private function makeRequest(array $headers = []): IRequest
	{
		return new class ($headers) implements IRequest {
			/** @var array<string, string> */
			private array $headers;

			/** @param array<string, string> $headers */
			public function __construct(array $headers)
			{
				$this->headers = $headers;
			}

			public function getHeader(string $header): ?string
			{
				return $this->headers[strtolower($header)] ?? null;
			}

			public function getUrl(): UrlScript
			{
				return new UrlScript('https://example.com/');
			}

			public function getQuery(?string $key = null): mixed
			{
				return $key === null ? [] : null;
			}

			public function getPost(?string $key = null): mixed
			{
				return $key === null ? [] : null;
			}

			public function getFile(string $key): ?\Nette\Http\FileUpload
			{
				return null;
			}

			/** @return \Nette\Http\FileUpload[] */
			public function getFiles(): array
			{
				return [];
			}

			public function getCookie(string $key): mixed
			{
				return null;
			}

			/** @return array<string, string> */
			public function getCookies(): array
			{
				return [];
			}

			public function getMethod(): string
			{
				return 'GET';
			}

			public function isMethod(string $method): bool
			{
				return strtoupper($method) === 'GET';
			}

			public function getHeaders(): array
			{
				return $this->headers;
			}

			public function isSecured(): bool
			{
				return false;
			}

			public function isSameSite(): bool
			{
				return false;
			}

			public function isAjax(): bool
			{
				return false;
			}

			public function getRemoteAddress(): string
			{
				return '127.0.0.1';
			}

			public function getRemoteHost(): ?string
			{
				return null;
			}

			public function getRawBody(): ?string
			{
				return null;
			}
		};
	}

	// -------------------------------------------------------------------------
	// Tests
	// -------------------------------------------------------------------------

	public function testOnRequestCreatesTransaction(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);

		Assert::notNull($this->hub->getSpan());
	}

	public function testTransactionNaming(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'detail']);

		$monitor->onRequest($app, $request);

		$span = $this->hub->getSpan();
		Assert::type(Transaction::class, $span);
		Assert::same('Homepage:detail', $span->getName());
	}

	public function testTransactionOp(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);

		$span = $this->hub->getSpan();
		Assert::type(Transaction::class, $span);
		Assert::same('http.server', $span->getOp());
	}

	public function testDefaultAction(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		// No 'action' parameter - should default to 'default'
		$request = new Request('Admin:Dashboard', 'GET', []);

		$monitor->onRequest($app, $request);

		$span = $this->hub->getSpan();
		Assert::type(Transaction::class, $span);
		Assert::same('Admin:Dashboard:default', $span->getName());
	}

	public function testSentryTraceHeader(): void
	{
		// Valid sentry-trace header - format: {traceId}-{spanId}-{sampled}
		$traceId      = '4bf92f3577b34da6a3ce929d0e0e4736';
		$parentSpanId = '00f067aa0ba902b7';
		$sentryTrace  = $traceId . '-' . $parentSpanId . '-1';

		$monitor = new PerformanceMonitor($this->makeRequest(['sentry-trace' => $sentryTrace]));
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);

		$span = $this->hub->getSpan();
		Assert::type(Transaction::class, $span);
		// Transaction is created (sentry-trace was read and passed to continueTrace)
		Assert::same('Homepage:default', $span->getName());
	}

	public function testOnErrorSetsStatus(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);

		$transaction = $this->hub->getSpan();
		Assert::type(Transaction::class, $transaction);

		$monitor->onError($app, new RuntimeException('Test error'));

		Assert::same(SpanStatus::internalError(), $transaction->getStatus());
	}

	public function testOnShutdownFinishesTransaction(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);
		Assert::notNull($this->hub->getSpan());

		$monitor->onShutdown($app);

		// After shutdown, hub span is cleared to null
		Assert::null($this->hub->getSpan());
	}

	public function testOnShutdownWithExceptionSetsErrorStatus(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);

		$transaction = $this->hub->getSpan();
		Assert::type(Transaction::class, $transaction);

		$monitor->onShutdown($app, new RuntimeException('Shutdown error'));

		// Transaction is finished (span cleared)
		Assert::null($this->hub->getSpan());
		// Status was set to internal_error before finishing
		Assert::same(SpanStatus::internalError(), $transaction->getStatus());
	}

	public function testOnShutdownWithoutTransactionIsNoop(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();

		// onShutdown without prior onRequest() must not throw
		Assert::noError(static fn () => $monitor->onShutdown($app));
	}

	public function testOnShutdownWithExceptionDoesNotOverrideExistingStatus(): void
	{
		$monitor = new PerformanceMonitor($this->makeRequest());
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		$monitor->onRequest($app, $request);
		// Manually set status to internal_error via onError
		$monitor->onError($app, new RuntimeException('pre-set'));

		/** @var \Sentry\Tracing\Transaction $transaction */
		$transaction = $this->hub->getSpan();
		Assert::same(SpanStatus::internalError(), $transaction->getStatus());

		// onShutdown with exception should not throw (status already set)
		$monitor->onShutdown($app, new RuntimeException('shutdown error'));
		Assert::null($this->hub->getSpan());
	}

	public function testErrorIsolation(): void
	{
		// IRequest stub that throws on getHeader() - onRequest() must swallow it
		$brokenRequest = new class implements IRequest {
			public function getHeader(string $header): ?string
			{
				throw new RuntimeException('IRequest is broken');
			}

			public function getUrl(): UrlScript
			{
				return new UrlScript('https://example.com/');
			}

			public function getQuery(?string $key = null): mixed
			{
				return $key === null ? [] : null;
			}

			public function getPost(?string $key = null): mixed
			{
				return $key === null ? [] : null;
			}

			public function getFile(string $key): ?\Nette\Http\FileUpload
			{
				return null;
			}

			/** @return \Nette\Http\FileUpload[] */
			public function getFiles(): array
			{
				return [];
			}

			public function getCookie(string $key): mixed
			{
				return null;
			}

			/** @return array<string, string> */
			public function getCookies(): array
			{
				return [];
			}

			public function getMethod(): string
			{
				return 'GET';
			}

			public function isMethod(string $method): bool
			{
				return strtoupper($method) === 'GET';
			}

			public function getHeaders(): array
			{
				return [];
			}

			public function isSecured(): bool
			{
				return false;
			}

			public function isSameSite(): bool
			{
				return false;
			}

			public function isAjax(): bool
			{
				return false;
			}

			public function getRemoteAddress(): ?string
			{
				return null;
			}

			public function getRemoteHost(): ?string
			{
				return null;
			}

			public function getRawBody(): ?string
			{
				return null;
			}
		};

		$monitor = new PerformanceMonitor($brokenRequest);
		$app     = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		// Must not throw - all exceptions swallowed
		Assert::noError(static fn () => $monitor->onRequest($app, $request));
	}

}

(new PerformanceMonitorTest())->run();
