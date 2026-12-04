<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests;

use ArrayObject;
use MichalPospiech\Sentry\Tests\Stub\RecordingTransport;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\SentrySdk;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

/**
 * Sensitive data must leave the process as [Filtered], whatever before_send the user adds.
 */
class RedactionTest extends TestCase
{

	public function testPasswordTokenAndAuthorizationAreFiltered(): void
	{
		$transport = RecordingTransport::install();

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		$request = $transport->lastEvent()?->getRequest();
		Assert::notNull($request);

		Assert::same('[Filtered]', $request['data']['password']);
		Assert::same('jane', $request['data']['username']);
		Assert::same('[Filtered]', $request['data']['nested']['api_key']);
		Assert::same('[Filtered]', $request['data']['list'][0]['secret']);

		Assert::same('token=[Filtered]&page=2', $request['query_string']);
		Assert::same('https://example.com/reset?token=[Filtered]&page=2#top', $request['url']);

		Assert::same(['[Filtered]'], $request['headers']['Authorization']);
		Assert::same(['application/json'], $request['headers']['Content-Type']);
	}

	public function testSensitiveHeadersAreAlwaysFiltered(): void
	{
		// A custom redact_keys list replaces the default keys, never the header minimum.
		$transport = RecordingTransport::install(['redact_keys' => ['custom']]);

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		$headers = $transport->lastEvent()?->getRequest()['headers'] ?? [];
		foreach (['Authorization', 'cookie', 'Set-Cookie', 'X-Api-Token', 'X-API-KEY', 'Proxy-Authorization'] as $name) {
			Assert::same(['[Filtered]'], $headers[$name], $name);
		}

		Assert::same('custom-header', $headers['X-Custom'][0]);
	}

	public function testHeaderMatchingRedactKeyIsFiltered(): void
	{
		$transport = RecordingTransport::install(['redact_keys' => ['x-custom']]);

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		Assert::same(['[Filtered]'], $transport->lastEvent()?->getRequest()['headers']['X-Custom'] ?? null);
	}

	public function testCookieValuesAreFiltered(): void
	{
		$transport = RecordingTransport::install();

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		Assert::same(
			['PHPSESSID' => '[Filtered]', 'theme' => '[Filtered]'],
			$transport->lastEvent()?->getRequest()['cookies'] ?? null,
		);
	}

	public function testJsonStringBodyIsFiltered(): void
	{
		$transport = RecordingTransport::install();

		$event = Event::createEvent();
		$event->setRequest(['data' => '{"password":"hunter2","name":"jane"}']);
		SentrySdk::getCurrentHub()->captureEvent($event);

		Assert::same(
			['password' => '[Filtered]', 'name' => 'jane'],
			$transport->lastEvent()?->getRequest()['data'] ?? null,
		);
	}

	public function testExtraAndContextsAreFiltered(): void
	{
		$transport = RecordingTransport::install();

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		$event = $transport->lastEvent();
		Assert::notNull($event);
		Assert::same(['password' => '[Filtered]', 'order' => 7], $event->getExtra());
		Assert::same(['secret' => '[Filtered]', 'amount' => 10], $event->getContexts()['payment']);
	}

	public function testBreadcrumbMetadataIsFiltered(): void
	{
		$transport = RecordingTransport::install();

		$event = Event::createEvent();
		$event->setBreadcrumb([
			new Breadcrumb(Breadcrumb::LEVEL_INFO, Breadcrumb::TYPE_HTTP, 'http', null, [
				'url' => 'https://api.example.com/v1/orders?api_key=k-1&page=3',
				'method' => 'GET',
			]),
			new Breadcrumb(Breadcrumb::LEVEL_INFO, Breadcrumb::TYPE_DEFAULT, 'auth', 'login', [
				'username' => 'jane',
				'credentials' => ['password' => 'hunter2'],
			]),
		]);
		SentrySdk::getCurrentHub()->captureEvent($event);

		$breadcrumbs = $transport->lastEvent()?->getBreadcrumbs() ?? [];
		Assert::count(2, $breadcrumbs);
		Assert::same(
			['url' => 'https://api.example.com/v1/orders?api_key=[Filtered]&page=3', 'method' => 'GET'],
			$breadcrumbs[0]->getMetadata(),
		);
		Assert::same(
			['username' => 'jane', 'credentials' => ['password' => '[Filtered]']],
			$breadcrumbs[1]->getMetadata(),
		);
		Assert::same('login', $breadcrumbs[1]->getMessage());
	}

	public function testRedactKeysAreCaseInsensitive(): void
	{
		$transport = RecordingTransport::install(['redact_keys' => ['PassWord']]);

		$event = Event::createEvent();
		$event->setRequest(['data' => ['PASSWORD' => 'x'], 'query_string' => 'password=x']);
		SentrySdk::getCurrentHub()->captureEvent($event);

		$request = $transport->lastEvent()?->getRequest();
		Assert::same(['PASSWORD' => '[Filtered]'], $request['data'] ?? null);
		Assert::same('password=[Filtered]', $request['query_string'] ?? null);
	}

	public function testUserBeforeSendKeepsRedactionAndDropEnvironments(): void
	{
		/** @var ArrayObject<int, mixed> $seen */
		$seen = new ArrayObject();
		$beforeSend = static function (Event $event, EventHint|null $hint) use ($seen): Event {
			$seen[] = $event->getRequest()['data']['password'] ?? null;
			$event->setTag('user_before_send', 'yes');

			return $event;
		};

		$transport = RecordingTransport::install(['options' => ['before_send' => $beforeSend]]);
		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		$event = $transport->lastEvent();
		Assert::notNull($event);
		Assert::same('yes', $event->getTags()['user_before_send'] ?? null);
		Assert::same('[Filtered]', $event->getRequest()['data']['password']);
		// The user callback runs after the package's own, so it already sees redacted data.
		Assert::same(['[Filtered]'], $seen->getArrayCopy());

		$transport = RecordingTransport::install([
			'environment' => 'dev',
			'drop_environments' => ['dev'],
			'options' => ['before_send' => $beforeSend],
		]);
		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		Assert::same([], $transport->events);
		// Dropped by the package before the user callback could see it.
		Assert::count(1, $seen);
	}

	public function testUserBeforeSendReturningNullDropsEvent(): void
	{
		$transport = RecordingTransport::install([
			'options' => ['before_send' => static fn (): Event|null => null],
		]);

		SentrySdk::getCurrentHub()->captureEvent(self::makeEvent());

		Assert::same([], $transport->events);
	}

	public function testTransactionsAreRedactedAndDropped(): void
	{
		$called = 0;
		$transport = RecordingTransport::install([
			'options' => [
				'before_send_transaction' => static function (Event $event) use (&$called): Event {
					$called++;

					return $event;
				},
			],
		]);

		$transaction = Event::createTransaction();
		$transaction->setRequest(['query_string' => 'token=abc', 'headers' => ['Cookie' => ['a=b']]]);
		SentrySdk::getCurrentHub()->captureEvent($transaction);

		$request = $transport->lastEvent()?->getRequest();
		Assert::same('token=[Filtered]', $request['query_string'] ?? null);
		Assert::same(['[Filtered]'], $request['headers']['Cookie'] ?? null);
		Assert::same(1, $called);

		$transport = RecordingTransport::install(['environment' => 'dev', 'drop_environments' => ['dev']]);
		SentrySdk::getCurrentHub()->captureEvent(Event::createTransaction());

		Assert::same([], $transport->events);
	}

	private static function makeEvent(): Event
	{
		$event = Event::createEvent();
		$event->setRequest([
			'url' => 'https://example.com/reset?token=abc123&page=2#top',
			'method' => 'POST',
			'query_string' => 'token=abc123&page=2',
			'data' => [
				'username' => 'jane',
				'password' => 'hunter2',
				'nested' => ['api_key' => 'k-123'],
				'list' => [['secret' => 's-1']],
			],
			'headers' => [
				'Authorization' => ['Bearer xyz'],
				'cookie' => ['PHPSESSID=abc'],
				'Set-Cookie' => ['a=b'],
				'X-Api-Token' => ['t'],
				'X-API-KEY' => ['k'],
				'Proxy-Authorization' => ['Basic p'],
				'Content-Type' => ['application/json'],
				'X-Custom' => ['custom-header'],
			],
			'cookies' => ['PHPSESSID' => 'abc', 'theme' => 'dark'],
		]);
		$event->setExtra(['password' => 'hunter2', 'order' => 7]);
		$event->setContext('payment', ['secret' => 's-2', 'amount' => 10]);

		return $event;
	}

}

(new RedactionTest())->run();
