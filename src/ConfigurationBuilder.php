<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry;

use Psr\Log\LoggerInterface;
use Sentry\Dsn;
use Sentry\HttpClient\HttpClientInterface;
use Sentry\Integration\IntegrationInterface;
use Sentry\Transport\TransportInterface;
use function array_filter;

final class ConfigurationBuilder
{

	private bool|null $attachMetricCodeLocations = null;

	private bool|null $attachStacktrace = null;

	/** @var callable|null */
	private $beforeBreadcrumb;

	/** @var callable|null */
	private $beforeSend;

	/** @var callable|null */
	private $beforeSendCheckIn;

	/** @var callable|null */
	private $beforeSendMetric;

	/** @var callable|null */
	private $beforeSendMetrics;

	/** @var callable|null */
	private $beforeSendLog;

	/** @var callable|null */
	private $beforeSendTransaction;

	private bool|null $captureSilencedErrors = null;

	/** @var array<string, callable>|null */
	private array|null $classSerializers = null;

	private int|null $contextLines = null;

	private bool|null $defaultIntegrations = null;

	private string|bool|Dsn|null $dsn = null;

	private bool|null $enableMetrics = null;

	private bool|null $enableLogs = null;

	private bool|null $enableTracing = null;

	private string|null $environment = null;

	private int|null $errorTypes = null;

	private HttpClientInterface|null $httpClient = null;

	private bool|null $httpCompression = null;

	private int|float|null $httpConnectTimeout = null;

	private string|null $httpProxy = null;

	private string|null $httpProxyAuthentication = null;

	private bool|null $httpSslNativeCa = null;

	private bool|null $httpSslVerifyPeer = null;

	private int|float|null $httpTimeout = null;

	private bool|null $httpEnableCurlShareHandle = null;

	/** @var array<class-string>|null */
	private array|null $ignoreExceptions = null;

	/** @var array<string>|null */
	private array|null $ignoreTransactions = null;

	/** @var array<string>|null */
	private array|null $inAppExclude = null;

	/** @var array<string>|null */
	private array|null $inAppInclude = null;

	/** @var array<IntegrationInterface>|callable|null */
	private $integrations;

	private LoggerInterface|null $logger = null;

	private int|null $logFlushThreshold = null;

	private int|null $metricFlushThreshold = null;

	private int|null $maxBreadcrumbs = null;

	private string|null $maxRequestBodySize = null;

	private int|null $maxValueLength = null;

	private int|null $orgId = null;

	/** @var array<string>|null */
	private array|null $prefixes = null;

	private int|float|null $profilesSampleRate = null;

	private string|null $release = null;

	private int|float|null $sampleRate = null;

	private bool|null $sendDefaultPii = null;

	private string|null $serverName = null;

	private bool|string|null $spotlight = null;

	private string|null $spotlightUrl = null;

	private bool|null $strictTraceContinuation = null;

	private bool|null $strictTracePropagation = null;

	/** @var array<string>|null */
	private array|null $tags = null;

	/** @var array<string>|null */
	private array|null $tracePropagationTargets = null;

	private int|float|null $tracesSampleRate = null;

	/** @var callable|null */
	private $tracesSampler;

	private TransportInterface|null $transport = null;

	private function __construct()
	{
		$this->attachMetricCodeLocations = null;
		$this->attachStacktrace = null;
		$this->beforeBreadcrumb = null;
		$this->beforeSend = null;
		$this->beforeSendCheckIn = null;
		$this->beforeSendMetric = null;
		$this->beforeSendMetrics = null;
		$this->beforeSendLog = null;
		$this->beforeSendTransaction = null;
		$this->captureSilencedErrors = null;
		$this->classSerializers = null;
		$this->contextLines = null;
		$this->defaultIntegrations = null;
		$this->dsn = null;
		$this->enableMetrics = null;
		$this->enableLogs = null;
		$this->enableTracing = null;
		$this->environment = null;
		$this->errorTypes = null;
		$this->httpClient = null;
		$this->httpCompression = null;
		$this->httpConnectTimeout = null;
		$this->httpProxy = null;
		$this->httpProxyAuthentication = null;
		$this->httpSslNativeCa = null;
		$this->httpSslVerifyPeer = null;
		$this->httpTimeout = null;
		$this->httpEnableCurlShareHandle = null;
		$this->ignoreExceptions = null;
		$this->ignoreTransactions = null;
		$this->inAppExclude = null;
		$this->inAppInclude = null;
		$this->integrations = null;
		$this->logger = null;
		$this->logFlushThreshold = null;
		$this->metricFlushThreshold = null;
		$this->maxBreadcrumbs = null;
		$this->maxRequestBodySize = null;
		$this->maxValueLength = null;
		$this->orgId = null;
		$this->prefixes = null;
		$this->profilesSampleRate = null;
		$this->release = null;
		$this->sampleRate = null;
		$this->sendDefaultPii = null;
		$this->serverName = null;
		$this->spotlight = null;
		$this->spotlightUrl = null;
		$this->strictTraceContinuation = null;
		$this->strictTracePropagation = null;
		$this->tags = null;
		$this->tracePropagationTargets = null;
		$this->tracesSampleRate = null;
		$this->tracesSampler = null;
		$this->transport = null;
	}

	public static function create(): self
	{
		return new self();
	}

	public function withAttachMetricCodeLocations(bool|null $attachMetricCodeLocations): self
	{
		$this->attachMetricCodeLocations = $attachMetricCodeLocations;

		return $this;
	}

	public function withAttachStacktrace(bool|null $attachStacktrace): self
	{
		$this->attachStacktrace = $attachStacktrace;

		return $this;
	}

	public function withBeforeBreadcrumb(callable|null $beforeBreadcrumb): self
	{
		$this->beforeBreadcrumb = $beforeBreadcrumb;

		return $this;
	}

	public function withBeforeSend(callable|null $beforeSend): self
	{
		$this->beforeSend = $beforeSend;

		return $this;
	}

	public function withBeforeSendCheckIn(callable|null $beforeSendCheckIn): self
	{
		$this->beforeSendCheckIn = $beforeSendCheckIn;

		return $this;
	}

	public function withBeforeSendMetric(callable|null $beforeSendMetric): self
	{
		$this->beforeSendMetric = $beforeSendMetric;

		return $this;
	}

	public function withBeforeSendMetrics(callable|null $beforeSendMetrics): self
	{
		$this->beforeSendMetrics = $beforeSendMetrics;

		return $this;
	}

	public function withBeforeSendLog(callable|null $beforeSendLog): self
	{
		$this->beforeSendLog = $beforeSendLog;

		return $this;
	}

	public function withBeforeSendTransaction(callable|null $beforeSendTransaction): self
	{
		$this->beforeSendTransaction = $beforeSendTransaction;

		return $this;
	}

	public function withCaptureSilencedErrors(bool|null $captureSilencedErrors): self
	{
		$this->captureSilencedErrors = $captureSilencedErrors;

		return $this;
	}

	/**
	 * @param array<string, callable>|null $classSerializers
	 */
	public function withClassSerializers(array|null $classSerializers): self
	{
		$this->classSerializers = $classSerializers;

		return $this;
	}

	public function withContextLines(int|null $contextLines): self
	{
		$this->contextLines = $contextLines;

		return $this;
	}

	public function withDefaultIntegrations(bool|null $defaultIntegrations): self
	{
		$this->defaultIntegrations = $defaultIntegrations;

		return $this;
	}

	public function withDsn(string|bool|Dsn|null $dsn): self
	{
		$this->dsn = $dsn;

		return $this;
	}

	public function withEnableMetrics(bool|null $enableMetrics): self
	{
		$this->enableMetrics = $enableMetrics;

		return $this;
	}

	public function withEnableLogs(bool|null $enableLogs): self
	{
		$this->enableLogs = $enableLogs;

		return $this;
	}

	public function withEnableTracing(bool|null $enableTracing): self
	{
		$this->enableTracing = $enableTracing;

		return $this;
	}

	public function withEnvironment(string|null $environment): self
	{
		$this->environment = $environment;

		return $this;
	}

	public function withErrorTypes(int|null $errorTypes): self
	{
		$this->errorTypes = $errorTypes;

		return $this;
	}

	public function withHttpClient(HttpClientInterface|null $httpClient): self
	{
		$this->httpClient = $httpClient;

		return $this;
	}

	public function withHttpCompression(bool|null $httpCompression): self
	{
		$this->httpCompression = $httpCompression;

		return $this;
	}

	public function withHttpConnectTimeout(int|float|null $httpConnectTimeout): self
	{
		$this->httpConnectTimeout = $httpConnectTimeout;

		return $this;
	}

	public function withHttpProxy(string|null $httpProxy): self
	{
		$this->httpProxy = $httpProxy;

		return $this;
	}

	public function withHttpProxyAuthentication(string|null $httpProxyAuthentication): self
	{
		$this->httpProxyAuthentication = $httpProxyAuthentication;

		return $this;
	}

	public function withHttpSslNativeCa(bool|null $httpSslNativeCa): self
	{
		$this->httpSslNativeCa = $httpSslNativeCa;

		return $this;
	}

	public function withHttpSslVerifyPeer(bool|null $httpSslVerifyPeer): self
	{
		$this->httpSslVerifyPeer = $httpSslVerifyPeer;

		return $this;
	}

	public function withHttpTimeout(int|float|null $httpTimeout): self
	{
		$this->httpTimeout = $httpTimeout;

		return $this;
	}

	public function withHttpEnableCurlShareHandle(bool|null $httpEnableCurlShareHandle): self
	{
		$this->httpEnableCurlShareHandle = $httpEnableCurlShareHandle;

		return $this;
	}

	/**
	 * @param array<class-string>|null $ignoreExceptions
	 */
	public function withIgnoreExceptions(array|null $ignoreExceptions): self
	{
		$this->ignoreExceptions = $ignoreExceptions;

		return $this;
	}

	/**
	 * @param array<string>|null $ignoreTransactions
	 */
	public function withIgnoreTransactions(array|null $ignoreTransactions): self
	{
		$this->ignoreTransactions = $ignoreTransactions;

		return $this;
	}

	/**
	 * @param array<string>|null $inAppExclude
	 */
	public function withInAppExclude(array|null $inAppExclude): self
	{
		$this->inAppExclude = $inAppExclude;

		return $this;
	}

	/**
	 * @param array<string>|null $inAppInclude
	 */
	public function withInAppInclude(array|null $inAppInclude): self
	{
		$this->inAppInclude = $inAppInclude;

		return $this;
	}

	/**
	 * @param array<IntegrationInterface>|callable|null $integrations
	 */
	public function withIntegrations(array|callable|null $integrations): self
	{
		$this->integrations = $integrations;

		return $this;
	}

	public function withLogger(LoggerInterface|null $logger): self
	{
		$this->logger = $logger;

		return $this;
	}

	public function withLogFlushThreshold(int|null $logFlushThreshold): self
	{
		$this->logFlushThreshold = $logFlushThreshold;

		return $this;
	}

	public function withMetricFlushThreshold(int|null $metricFlushThreshold): self
	{
		$this->metricFlushThreshold = $metricFlushThreshold;

		return $this;
	}

	public function withMaxBreadcrumbs(int|null $maxBreadcrumbs): self
	{
		$this->maxBreadcrumbs = $maxBreadcrumbs;

		return $this;
	}

	public function withMaxRequestBodySize(string|null $maxRequestBodySize): self
	{
		$this->maxRequestBodySize = $maxRequestBodySize;

		return $this;
	}

	public function withMaxValueLength(int|null $maxValueLength): self
	{
		$this->maxValueLength = $maxValueLength;

		return $this;
	}

	public function withOrgId(int|null $orgId): self
	{
		$this->orgId = $orgId;

		return $this;
	}

	/**
	 * @param array<string>|null $prefixes
	 */
	public function withPrefixes(array|null $prefixes): self
	{
		$this->prefixes = $prefixes;

		return $this;
	}

	public function withProfilesSampleRate(int|float|null $profilesSampleRate): self
	{
		$this->profilesSampleRate = $profilesSampleRate;

		return $this;
	}

	public function withRelease(string|null $release): self
	{
		$this->release = $release;

		return $this;
	}

	public function withSampleRate(int|float|null $sampleRate): self
	{
		$this->sampleRate = $sampleRate;

		return $this;
	}

	public function withSendDefaultPii(bool|null $sendDefaultPii): self
	{
		$this->sendDefaultPii = $sendDefaultPii;

		return $this;
	}

	public function withServerName(string|null $serverName): self
	{
		$this->serverName = $serverName;

		return $this;
	}

	public function withSpotlight(bool|string|null $spotlight): self
	{
		$this->spotlight = $spotlight;

		return $this;
	}

	public function withSpotlightUrl(string|null $spotlightUrl): self
	{
		$this->spotlightUrl = $spotlightUrl;

		return $this;
	}

	public function withStrictTraceContinuation(bool|null $strictTraceContinuation): self
	{
		$this->strictTraceContinuation = $strictTraceContinuation;

		return $this;
	}

	public function withStrictTracePropagation(bool|null $strictTracePropagation): self
	{
		$this->strictTracePropagation = $strictTracePropagation;

		return $this;
	}

	/**
	 * @param array<string>|null $tags
	 */
	public function withTags(array|null $tags): self
	{
		$this->tags = $tags;

		return $this;
	}

	/**
	 * @param array<string>|null $tracePropagationTargets
	 */
	public function withTracePropagationTargets(array|null $tracePropagationTargets): self
	{
		$this->tracePropagationTargets = $tracePropagationTargets;

		return $this;
	}

	public function withTracesSampleRate(int|float|null $tracesSampleRate): self
	{
		$this->tracesSampleRate = $tracesSampleRate;

		return $this;
	}

	public function withTracesSampler(callable|null $tracesSampler): self
	{
		$this->tracesSampler = $tracesSampler;

		return $this;
	}

	public function withTransport(TransportInterface|null $transport): self
	{
		$this->transport = $transport;

		return $this;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function build(): array
	{
		return array_filter([
			'attach_metric_code_locations' => $this->attachMetricCodeLocations,
			'attach_stacktrace' => $this->attachStacktrace,
			'before_breadcrumb' => $this->beforeBreadcrumb,
			'before_send' => $this->beforeSend,
			'before_send_check_in' => $this->beforeSendCheckIn,
			'before_send_metric' => $this->beforeSendMetric,
			'before_send_metrics' => $this->beforeSendMetrics,
			'before_send_log' => $this->beforeSendLog,
			'before_send_transaction' => $this->beforeSendTransaction,
			'capture_silenced_errors' => $this->captureSilencedErrors,
			'class_serializers' => $this->classSerializers,
			'context_lines' => $this->contextLines,
			'default_integrations' => $this->defaultIntegrations,
			'dsn' => $this->dsn,
			'enable_metrics' => $this->enableMetrics,
			'enable_logs' => $this->enableLogs,
			'enable_tracing' => $this->enableTracing,
			'environment' => $this->environment,
			'error_types' => $this->errorTypes,
			'http_client' => $this->httpClient,
			'http_compression' => $this->httpCompression,
			'http_connect_timeout' => $this->httpConnectTimeout,
			'http_proxy' => $this->httpProxy,
			'http_proxy_authentication' => $this->httpProxyAuthentication,
			'http_ssl_native_ca' => $this->httpSslNativeCa,
			'http_ssl_verify_peer' => $this->httpSslVerifyPeer,
			'http_timeout' => $this->httpTimeout,
			'http_enable_curl_share_handle' => $this->httpEnableCurlShareHandle,
			'ignore_exceptions' => $this->ignoreExceptions,
			'ignore_transactions' => $this->ignoreTransactions,
			'in_app_exclude' => $this->inAppExclude,
			'in_app_include' => $this->inAppInclude,
			'integrations' => $this->integrations,
			'logger' => $this->logger,
			'log_flush_threshold' => $this->logFlushThreshold,
			'metric_flush_threshold' => $this->metricFlushThreshold,
			'max_breadcrumbs' => $this->maxBreadcrumbs,
			'max_request_body_size' => $this->maxRequestBodySize,
			'max_value_length' => $this->maxValueLength,
			'org_id' => $this->orgId,
			'prefixes' => $this->prefixes,
			'profiles_sample_rate' => $this->profilesSampleRate,
			'release' => $this->release,
			'sample_rate' => $this->sampleRate,
			'send_default_pii' => $this->sendDefaultPii,
			'server_name' => $this->serverName,
			'spotlight' => $this->spotlight,
			'spotlight_url' => $this->spotlightUrl,
			'strict_trace_continuation' => $this->strictTraceContinuation,
			'strict_trace_propagation' => $this->strictTracePropagation,
			'tags' => $this->tags,
			'trace_propagation_targets' => $this->tracePropagationTargets,
			'traces_sample_rate' => $this->tracesSampleRate,
			'traces_sampler' => $this->tracesSampler,
			'transport' => $this->transport,
		], static fn ($value): bool => $value !== null);
	}

}
