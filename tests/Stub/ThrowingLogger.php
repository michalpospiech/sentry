<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Stub;

use RuntimeException;
use Tracy\ILogger;

/**
 * ILogger stub that records the call and then throws.
 */
final class ThrowingLogger implements ILogger
{

	/** @var list<array{mixed, string}> */
	public array $logged = [];

	public function log(mixed $value, string $level = self::INFO): ?string
	{
		$this->logged[] = [$value, $level];

		throw new RuntimeException('Logger internal failure');
	}

}
