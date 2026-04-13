<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette72\Tracy;

use Sentry\SentrySdk;
use Sentry\Severity;
use Throwable;
use Tracy\ILogger;
use function get_class;
use function in_array;
use function microtime;

final class SentryLogger implements ILogger
{

	/** @var list<array{type: string, value: string, level: string, time: float}> */
	private $capturedEvents = [];

	/** @var bool */
	private $captureMessages;

	/** @var list<string> */
	private $captureLevels;

	/**
	 * @param list<string> $captureLevels Tracy levels to forward to Sentry (others are ignored)
	 */
	public function __construct(bool $captureMessages, array $captureLevels)
	{
		$this->captureMessages = $captureMessages;
		$this->captureLevels = $captureLevels;
	}

	/**
	 * @return list<array{type: string, value: string, level: string, time: float}>
	 */
	public function getCapturedEvents(): array
	{
		return $this->capturedEvents;
	}

	private static function mapSeverity(string $level): Severity
	{
		switch ($level) {
			case ILogger::DEBUG:
				return Severity::debug();
			case ILogger::INFO:
				return Severity::info();
			case ILogger::WARNING:
				return Severity::warning();
			case ILogger::ERROR:
				return Severity::error();
			case ILogger::EXCEPTION:
			case ILogger::CRITICAL:
				return Severity::fatal();
			default:
				return Severity::error();
		}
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
		if (!in_array($level, $this->captureLevels, true)) {
			return null;
		}

		try {
			$hub = SentrySdk::getCurrentHub();

			if ($value instanceof Throwable) {
				$hub->captureException($value);
				$this->capturedEvents[] = [
					'type' => 'exception',
					'value' => get_class($value) . ': ' . $value->getMessage(),
					'level' => $level,
					'time' => microtime(true),
				];
			} elseif ($this->captureMessages) {
				$hub->captureMessage(
					(string) $value,
					self::mapSeverity($level)
				);
				$this->capturedEvents[] = [
					'type' => 'message',
					'value' => (string) $value,
					'level' => $level,
					'time' => microtime(true),
				];
			}
		} catch (Throwable $e) {
			// Never block Tracy logging (D-07)
		}

		return null;
	}

}
