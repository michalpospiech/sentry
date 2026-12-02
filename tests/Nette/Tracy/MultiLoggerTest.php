<?php declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Tracy;

use MichalPospiech\Sentry\Nette\Tracy\MultiLogger;
use MichalPospiech\Sentry\Tests\Stub\StubLogger;
use MichalPospiech\Sentry\Tests\Stub\ThrowingLogger;
use Tester\Assert;
use Tester\TestCase;
use Tracy\ILogger;

require __DIR__ . '/../../bootstrap.php';

class MultiLoggerTest extends TestCase
{

	public function testDispatchesToAllLoggers(): void
	{
		$logger1 = new StubLogger();
		$logger2 = new StubLogger();

		$multi = new MultiLogger($logger1, $logger2);
		$multi->log('message', ILogger::INFO);

		Assert::count(1, $logger1->logged);
		Assert::count(1, $logger2->logged);
		Assert::same('message', $logger1->logged[0][0]);
		Assert::same('message', $logger2->logged[0][0]);
	}

	public function testReturnsFirstNonNullResult(): void
	{
		$logger1 = new StubLogger(null);
		$logger2 = new StubLogger('/path/to/log');

		$multi = new MultiLogger($logger1, $logger2);
		$result = $multi->log('event', ILogger::ERROR);

		Assert::same('/path/to/log', $result);
	}

	public function testReturnsFirstLoggerResult(): void
	{
		$logger1 = new StubLogger('/path1');
		$logger2 = new StubLogger('/path2');

		$multi = new MultiLogger($logger1, $logger2);
		$result = $multi->log('event', ILogger::WARNING);

		Assert::same('/path1', $result);
	}

	public function testContinuesOnLoggerException(): void
	{
		$throwingLogger = new ThrowingLogger();
		$normalLogger = new StubLogger('/normal/path');

		$multi = new MultiLogger($throwingLogger, $normalLogger);
		$result = $multi->log('test', ILogger::ERROR);

		Assert::count(1, $throwingLogger->logged);
		Assert::count(1, $normalLogger->logged);
		Assert::same('/normal/path', $result);
	}

	public function testEmptyLoggersReturnsNull(): void
	{
		$multi = new MultiLogger();
		$result = $multi->log('anything', ILogger::DEBUG);

		Assert::null($result);
	}

}

(new MultiLoggerTest())->run();
