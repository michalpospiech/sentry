<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette\Tracy;

use Throwable;
use Tracy\ILogger;
use function array_values;

final class MultiLogger implements ILogger
{

	/** @var list<ILogger> */
	private array $loggers;

	public function __construct(ILogger ...$loggers)
	{
		$this->loggers = array_values($loggers);
	}

	public function log(mixed $value, string $level = ILogger::INFO): string|null
	{
		$result = null;
		foreach ($this->loggers as $logger) {
			try {
				$logged = $logger->log($value, $level);
			} catch (Throwable) {
				continue;
			}

			if ($result === null && $logged !== null) {
				$result = $logged; // first non-null is the Tracy log file path
			}
		}

		return $result;
	}

}
