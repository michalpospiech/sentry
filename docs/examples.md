# Examples

---

## Web Application (Plain PHP)

Initialize Sentry as early as possible - ideally the very first thing in `public/index.php` or your bootstrap file.

```php
<?php declare(strict_types=1);

use MichalPospiech\Sentry\Bootstrap;

require __DIR__ . '/../vendor/autoload.php';

Bootstrap::init([
    // Identification (treat as required by company standard)
    'service' => 'my-service',
    'project' => 'my-project',
    'stack'   => 'php',

    // Enrich context once at init time
    'context_provider' => function (\Sentry\State\Scope $scope): void {
        // Add any context available at init
        $scope->setTag('region', 'eu-central-1');
        $scope->setExtra('php_memory_limit', ini_get('memory_limit'));
    },

    // Tuning for production (values are env-var fallback defaults)
    // 'sample_rate'          => 1.0,
    // 'http_connect_timeout' => 2,
    // 'http_timeout'         => 5,
    // 'flush_timeout'        => 2,
    // 'drop_environments'    => ['dev'],
]);

// Later, after authentication:
// Bootstrap::setUser(['id' => $user->getId()]);
// Bootstrap::tag('tenant', $tenant->getSlug());
```

If `SENTRY_DSN` is missing or `SENTRY_ENABLED=0`, `init()` returns `null` and does nothing. No defensive checks needed.

---

## CLI / Cron Job

Flush explicitly at the end. With the default HTTP transport events are already sent when captured, but a buffering transport would otherwise lose them when the process exits.

```php
<?php declare(strict_types=1);

use MichalPospiech\Sentry\Bootstrap;

require __DIR__ . '/../vendor/autoload.php';

Bootstrap::init([
    'service' => 'my-service',
    'stack'   => 'cli',
]);

$exitCode = 0;

try {
    // Job logic
    runJob();
} catch (\Throwable $e) {
    \Sentry\captureException($e);
    Bootstrap::flush(5); // flush before re-throwing so events are delivered
    $exitCode = 1;
    throw $e;
} finally {
    // Always flush at the end of the script - covers warnings, breadcrumbs, etc.
    Bootstrap::flush(5);
}

exit($exitCode);
```

> **Tip:** Use a higher `flush_timeout` (e.g., 5 s) for cron jobs - worker occupancy is not a concern in CLI.

---

## Plain PHP With ConfigurationBuilder

Use `ConfigurationBuilder` when you want a typed way to build raw Sentry SDK options for the `options` key.

```php
<?php declare(strict_types=1);

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\ConfigurationBuilder;

require __DIR__ . '/../vendor/autoload.php';

Bootstrap::init([
    'service' => 'my-service',
    'project' => 'my-project',
    'stack' => 'php',
    'dsn' => $_ENV['SENTRY_DSN'] ?? null,
    'options' => ConfigurationBuilder::create()
        ->withMaxBreadcrumbs(50)
        ->withAttachStacktrace(true)
        ->withMaxRequestBodySize('always')
        ->build(),
]);
```

`ConfigurationBuilder` does not replace package-specific keys like `service`, `project`, `stack`, `dsn`, `environment`, `async_flush`, or `flush_timeout`; those still belong directly in the `Bootstrap::init()` array.

---

## Nette Application

With the DI extension, no PHP bootstrap code is needed. The extension calls `Bootstrap::init()` during container initialization.

**config.neon:**

```neon
extensions:
    sentry: MichalPospiech\Sentry\Nette\SentryExtension

sentry:
    # DSN (use env var reference - never hardcode)
    dsn: %env.SENTRY_DSN%

    # Identification tags (strongly recommended)
    service: my-service
    project: my-project
    stack: php

    # Drop dev events without removing the DSN
    drop_environments:
    	- dev

    # Tracy bridge - capture warnings and above
    captureMessages: true
    captureLevels:
    	- warning
    	- error
    	- exception
    	- critical

    # Tracy bridge - autowire MultiLogger for Tracy\ILogger so injected loggers reach Sentry too
    autowireLogger: true

    # Integrations (all enabled by default when packages are installed)
    applicationIntegration: true   # breadcrumbs per request
    securityIntegration: true      # user id/email/roles on events
    sessionIntegration: true       # session_id tag (hashed session ID) on events

    # Optional: performance monitoring
    # traces_sample_rate: 0.1
    # performanceMonitoring: true
```

**No `public/index.php` changes needed.** The extension wires everything during container compilation.

For user context enrichment (e.g., after login), you can still call `Bootstrap::setUser()` or `Bootstrap::tag()` from a presenter or service - the extension and plain API are fully compatible.

---

## Worker / Long-Running Process

Workers run continuously and process many jobs in a single PHP process. Initialize once at startup and flush after each job cycle.

```php
<?php declare(strict_types=1);

use MichalPospiech\Sentry\Bootstrap;

require __DIR__ . '/../vendor/autoload.php';

Bootstrap::init([
    'service'     => 'my-service',
    'stack'       => 'worker',
    'async_flush' => false, // the default; stated here because we flush manually in the loop
]);

// Signal handler for graceful shutdown
$running = true;
pcntl_signal(SIGTERM, function () use (&$running): void { $running = false; });
pcntl_signal(SIGINT,  function () use (&$running): void { $running = false; });

while ($running) {
    pcntl_signal_dispatch();

    try {
        $job = fetchNextJob(); // your queue implementation

        if ($job === null) {
            sleep(1);
            continue;
        }

        processJob($job);

    } catch (\Throwable $e) {
        \Sentry\captureException($e);
    } finally {
        // Flush after each job so events are delivered promptly
        Bootstrap::flush(3);
    }
}

// Final flush on clean shutdown
Bootstrap::flush(5);
```

> **Note:** Keep `async_flush` off in workers: there is no response to finish, and the manual flush in the loop already delivers buffered events. With the default HTTP transport events are sent as they are captured, so the flush only matters for buffering transports.
