<?php declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Tracy;

use MichalPospiech\Sentry\Nette\Tracy\SentryLogger;
use MichalPospiech\Sentry\Tests\Stub\RecordingHub;
use MichalPospiech\Sentry\Tests\Stub\ThrowingHub;
use Sentry\Severity;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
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
		$hub = new RecordingHub();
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
		$hub = new RecordingHub();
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
			$hub = new RecordingHub();
			SentrySdk::setCurrentHub($hub);
			$logger = new SentryLogger(true, [$tracyLevel]);

			if ($tracyLevel === ILogger::EXCEPTION) {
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
		$hub = new RecordingHub();
		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$logger->log('msg', ILogger::WARNING);

		Assert::count(0, $hub->messages);
		Assert::count(0, $hub->exceptions);
	}

	public function testCaptureMessagesDisabled(): void
	{
		$hub = new RecordingHub();
		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(false, [ILogger::WARNING, ILogger::EXCEPTION]);

		$logger->log('msg', ILogger::WARNING);
		Assert::count(0, $hub->messages);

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
		$hub = new RecordingHub();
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
		$hub = new RecordingHub();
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
		$hub = new RecordingHub();
		SentrySdk::setCurrentHub($hub);

		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$logger->log('msg', ILogger::WARNING);

		Assert::same([], $logger->getCapturedEvents());
	}

	public function testCapturedEventsNotRecordedWhenHubThrows(): void
	{
		SentrySdk::setCurrentHub(new ThrowingHub());

		$logger = new SentryLogger(true, [ILogger::EXCEPTION, ILogger::WARNING]);
		$logger->log(new \RuntimeException('err'), ILogger::EXCEPTION);
		$logger->log('msg', ILogger::WARNING);

		Assert::same([], $logger->getCapturedEvents());
	}

	public function testErrorIsolation(): void
	{
		SentrySdk::setCurrentHub(new ThrowingHub());

		$logger = new SentryLogger(true, [ILogger::EXCEPTION, ILogger::WARNING]);

		$result = $logger->log(new \RuntimeException('err'), ILogger::EXCEPTION);
		Assert::null($result);

		$result2 = $logger->log('message', ILogger::WARNING);
		Assert::null($result2);
	}

}

(new SentryLoggerTest())->run();
