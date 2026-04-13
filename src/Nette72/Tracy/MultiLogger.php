<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette72\Tracy;

use Throwable;
use Tracy\ILogger;
use function array_values;

final class MultiLogger implements ILogger
{

	/** @var list<ILogger> */
	private $loggers;

	public function __construct(ILogger ...$loggers)
	{
		$this->loggers = array_values($loggers);
	}

	/**
	 * @param mixed $value
	 * @param string $level
	 * @return string|null
	 *
	 * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
	 * @phpcsSuppress SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
	 */
	public function log($value, $level = ILogger::INFO)
	{
		$result = null;
		foreach ($this->loggers as $logger) {
			try {
				$logged = $logger->log($value, $level);
			} catch (Throwable $e) {
				continue;
			}

			if ($result === null && $logged !== null) {
				$result = $logged; // first non-null is the Tracy log file path
			}
		}

		return $result;
	}

}
