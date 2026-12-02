<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Stub;

use Tracy\ILogger;

/**
 * Simple ILogger stub that records calls and returns a configurable value.
 */
final class StubLogger implements ILogger
{

	/** @var list<array{mixed, string}> */
	public array $logged = [];

	public function __construct(
		private readonly ?string $returnValue = null,
	)
	{
	}

	public function log(mixed $value, string $level = self::INFO): ?string
	{
		$this->logged[] = [$value, $level];

		return $this->returnValue;
	}

}
