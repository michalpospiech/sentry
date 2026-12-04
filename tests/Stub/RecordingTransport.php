<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Stub;

use MichalPospiech\Sentry\Config;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use function count;

/**
 * Transport that keeps events in memory instead of sending them over the network.
 */
final class RecordingTransport implements TransportInterface
{

	/** @var list<Event> */
	public array $events = [];

	/**
	 * Builds a real client from the package config (Config::buildOptions()) with this transport
	 * and makes it the current hub, so events go through the SDK pipeline and the package's
	 * before_send / before_send_transaction callbacks.
	 *
	 * @param array<string, mixed> $config Bootstrap::init() config; a DSN is added when missing.
	 */
	public static function install(array $config = []): self
	{
		$config += ['dsn' => 'https://public@sentry.example.com/1', 'environment' => 'test'];

		$transport = new self();
		$client = ClientBuilder::create(Config::buildOptions($config))
			->setTransport($transport)
			->getClient();
		SentrySdk::setCurrentHub(new Hub($client));

		return $transport;
	}

	public function send(Event $event): Result
	{
		$this->events[] = $event;

		return new Result(ResultStatus::success(), $event);
	}

	public function close(int|null $timeout = null): Result
	{
		return new Result(ResultStatus::success());
	}

	public function lastEvent(): Event|null
	{
		return $this->events[count($this->events) - 1] ?? null;
	}

}
