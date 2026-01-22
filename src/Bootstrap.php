<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry;

use Sentry;
use Throwable;
use function array_key_exists;
use function call_user_func;
use function count;
use function is_callable;
use function is_string;
use function strlen;
use function trim;
use const PHP_SAPI;
use const PHP_VERSION;

final class Bootstrap
{

	/** @var bool */
	private static $initialized = false;

	/**
	 * @param array<string, mixed> $config
	 */
	public static function init(array $config = []): ?Sentry\State\HubInterface
	{
		if (self::$initialized) {
			return Sentry\SentrySdk::getCurrentHub();
		}

		$options = Config::buildOptions($config);
		if (
			count($options) === 0
			|| !array_key_exists('dsn', $options)
			|| !is_string($options['dsn'])
			|| strlen(
				trim($options['dsn'])
			) === 0
		) {
			return null;
		}

		Sentry\init($options);
		self::$initialized = true;

		self::configureScope(static function (Sentry\State\Scope $scope) use ($config, $options): void {
			if (self::validateTag($config, 'service')) {
				$scope->setTag('service', $config['service']);
			}

			if (self::validateTag($config, 'project')) {
				$scope->setTag('project', $config['project']);
			}

			if (self::validateTag($config, 'stack')) {
				$scope->setTag('stack', $config['stack']);
			}

			$scope->setTag('php.version', PHP_VERSION);
			$scope->setTag('sapi', PHP_SAPI);

			if (self::validateTag($config, 'environment')) {
				$scope->setTag('environment', $options['environment']);
			}

			if (self::validateTag($config, 'release')) {
				$scope->setTag('release', $options['release']);
			}

			if (self::validateTag($config, 'server_name')) {
				$scope->setTag('server_name', $options['server_name']);
			}

			if (array_key_exists('context_provider', $config) && is_callable($config['context_provider'])) {
				try {
					call_user_func($config['context_provider'], $scope);
				} catch (Throwable $exception) {
					// Never block error reporting due to context
				}
			}
		});

		return Sentry\SentrySdk::getCurrentHub();
	}

	/**
	 * @param callable $cb function(Scope $scope): void
	 */
	public static function configureScope(callable $cb): void
	{
		if (!self::$initialized) {
			return;
		}

		Sentry\configureScope($cb);
	}

	/**
	 * @param array<string, string> $user ['id' => '123', 'email' => 'a@b.com', ...]
	 */
	public static function setUser(array $user): void
	{
		self::configureScope(static function (Sentry\State\Scope $scope) use ($user): void {
			$scope->setUser($user);
		});
	}

	public static function tag(string $key, string $value): void
	{
		self::configureScope(static function (Sentry\State\Scope $scope) use ($key, $value): void {
			$scope->setTag($key, $value);
		});
	}

	/**
	 * @param array<string, mixed> $config
	 * @param "string" $type
	 */
	public static function validateTag(array $config, string $key, string $type = 'string'): bool
	{
		switch ($type) {
			case 'string':
				return array_key_exists($key, $config) && is_string($config[$key]) && strlen(trim($config[$key])) > 0;
			default:
				return false;
		}
	}

	public static function flush(int $timeoutSeconds = 2): void
	{
		if (!self::$initialized) {
			return;
		}

		$hub = Sentry\SentrySdk::getCurrentHub();
		$client = $hub->getClient();

		if ($client instanceof Sentry\ClientInterface) {
			$client->flush($timeoutSeconds);
		}
	}

}
