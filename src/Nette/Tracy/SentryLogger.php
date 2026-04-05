<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette\Tracy;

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
	private array $capturedEvents = [];

	/**
	 * @param list<string> $captureLevels Tracy levels to forward to Sentry (others are ignored)
	 */
	public function __construct(
		private readonly bool $captureMessages,
		private readonly array $captureLevels,
	)
	{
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
		return match ($level) {
			ILogger::DEBUG => Severity::debug(),
			ILogger::INFO => Severity::info(),
			ILogger::WARNING => Severity::warning(),
			ILogger::ERROR => Severity::error(),
			ILogger::EXCEPTION, ILogger::CRITICAL => Severity::fatal(),
			default => Severity::error(),
		};
	}

	public function log(mixed $value, string $level = ILogger::INFO): ?string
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
					self::mapSeverity($level),
				);
				$this->capturedEvents[] = [
					'type' => 'message',
					'value' => (string) $value,
					'level' => $level,
					'time' => microtime(true),
				];
			}
		} catch (Throwable) {
			// Never block Tracy logging (D-07)
		}

		return null;
	}

}
