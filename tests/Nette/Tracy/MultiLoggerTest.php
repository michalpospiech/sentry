<?php declare(strict_types=1);

namespace eSportsCZ\Sentry\Tests\Nette\Tracy;

use eSportsCZ\Sentry\Nette\Tracy\MultiLogger;
use Tester\Assert;
use Tester\TestCase;
use Tracy\ILogger;

require __DIR__ . '/../../bootstrap.php';

/**
 * Creates a simple stub ILogger that records calls and returns a configurable value.
 */
function makeStubLogger(?string $returnValue = null): ILogger
{
	return new class ($returnValue) implements ILogger {
		/** @var list<array{mixed, string}> */
		public array $logged = [];

		public function __construct(private readonly ?string $returnValue)
		{
		}

		public function log(mixed $value, string $level = self::INFO): ?string
		{
			$this->logged[] = [$value, $level];
			return $this->returnValue;
		}
	};
}

/**
 * Creates a stub ILogger that throws on every log() call.
 */
function makeThrowingLogger(): ILogger
{
	return new class implements ILogger {
		/** @var list<array{mixed, string}> */
		public array $logged = [];

		public function log(mixed $value, string $level = self::INFO): ?string
		{
			$this->logged[] = [$value, $level];
			throw new \RuntimeException('Logger internal failure');
		}
	};
}

class MultiLoggerTest extends TestCase
{

	public function testDispatchesToAllLoggers(): void
	{
		$logger1 = makeStubLogger();
		$logger2 = makeStubLogger();

		$multi = new MultiLogger($logger1, $logger2);
		$multi->log('message', ILogger::INFO);

		Assert::count(1, $logger1->logged);
		Assert::count(1, $logger2->logged);
		Assert::same('message', $logger1->logged[0][0]);
		Assert::same('message', $logger2->logged[0][0]);
	}

	public function testReturnsFirstNonNullResult(): void
	{
		$logger1 = makeStubLogger(null);        // returns null
		$logger2 = makeStubLogger('/path/to/log');  // returns a path

		$multi = new MultiLogger($logger1, $logger2);
		$result = $multi->log('event', ILogger::ERROR);

		Assert::same('/path/to/log', $result);
	}

	public function testReturnsFirstLoggerResult(): void
	{
		$logger1 = makeStubLogger('/path1');
		$logger2 = makeStubLogger('/path2');

		$multi = new MultiLogger($logger1, $logger2);
		$result = $multi->log('event', ILogger::WARNING);

		// First non-null wins - logger1 returns '/path1' which must be kept
		Assert::same('/path1', $result);
	}

	public function testContinuesOnLoggerException(): void
	{
		$throwingLogger = makeThrowingLogger();
		$normalLogger = makeStubLogger('/normal/path');

		$multi = new MultiLogger($throwingLogger, $normalLogger);
		$result = $multi->log('test', ILogger::ERROR);

		// Throwing logger was called before it threw
		Assert::count(1, $throwingLogger->logged);

		// Normal logger is still called after the throwing logger fails
		Assert::count(1, $normalLogger->logged);

		// Result comes from the second (non-throwing) logger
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
