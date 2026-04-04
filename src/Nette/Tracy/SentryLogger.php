<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette\Tracy;

use Sentry\SentrySdk;
use Sentry\Severity;
use Throwable;
use Tracy\ILogger;
use function in_array;

final readonly class SentryLogger implements ILogger
{

	/**
	 * @param list<string> $captureLevels Tracy levels to forward to Sentry (others are ignored)
	 */
	public function __construct(
		private bool $captureMessages,
		private array $captureLevels,
	)
	{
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
			} elseif ($this->captureMessages) {
				$hub->captureMessage(
					(string) $value,
					self::mapSeverity($level),
				);
			}
		} catch (Throwable) {
			// Never block Tracy logging (D-07)
		}

		return null;
	}

}
