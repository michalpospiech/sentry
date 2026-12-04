# Troubleshooting

---

## Nothing Is Being Sent

Work through this checklist in order:

1. **`SENTRY_DSN` is set and non-empty** - check the environment variable is exported and the DSN is valid (starts with `https://...@...`).

   Enabled Sentry without a DSN is a silent no-op by default. Set `require_dsn: true` to make `Bootstrap::init()` (and with it the Nette container initialization) throw `MichalPospiech\Sentry\MissingDsnException` instead, e.g. in production config.

2. **`SENTRY_ENABLED` is not `0`** - the default is `1` (enabled). If this is set to `0` or `false`, `Bootstrap::init()` returns `null` immediately.
3. **You are not in a dropped environment** - check `drop_environments` in your config. If the current `APP_ENV` (or `environment`) is in that list, all events are silently dropped before they reach Sentry.
4. **For CLI jobs with a buffering transport: you call `Bootstrap::flush()`** - otherwise buffered events are lost when the process exits. See [examples.md - CLI / Cron Job](examples.md#cli--cron-job).
5. **`Bootstrap::init()` was called before any errors occur** - call it as early as possible (e.g., the very first line of `public/index.php` or the bootstrap file), before any code that might throw.

---

## Nette: Errors Are Only Reported in Debug Mode

Symptom: exceptions show up in Sentry while browsing with debug mode on, but a production request
that ends in a 500 leaves no event behind.

In debug mode Nette does not set an error presenter, so the exception escapes `Application::run()`
and is picked up by the Sentry SDK's global exception handler. With debug mode off, `Application`
catches it and hands it to the error presenter - and a typical error presenter logs through an
injected `Tracy\ILogger`, not through `Debugger::log()`. If that injected logger is Tracy's plain
file logger, the error is written to disk and never sent.

This is what `autowireLogger` (enabled by default since 2.2.0) fixes - see
[Logger autowiring](nette.md#logger-autowiring). If you are on an older version, or you set
`autowireLogger: false`, either inject `@sentry.multiLogger` explicitly or log through
`Tracy\Debugger::log()`.

The same applies to any other component that logs through DI: an Apitte error decorator, a Symfony
Console error listener, a queue worker's failure handler.

---

## Server Saturation / PHP-FPM Workers

The Sentry PHP SDK 4 sends every event synchronously while it is captured. If your Sentry/GlitchTip endpoint is slow, overloaded, or rate-limiting requests, each captured event holds the PHP-FPM worker - and the response - for up to `http_timeout` seconds. Tune these knobs:

```php
Bootstrap::init([
    'service' => 'my-service',

    // Drop to 1 s: fail fast if GlitchTip can't accept a connection
    'http_connect_timeout' => 1,

    // Drop to 3 s: give up on slow responses sooner
    'http_timeout' => 3,

    // Only send 20% of errors - reduces volume to Sentry/GlitchTip
    'sample_rate' => 0.2,
]);
```

Or via environment variables (no code change required):

```sh
SENTRY_HTTP_CONNECT_TIMEOUT=1
SENTRY_HTTP_TIMEOUT=3
SENTRY_SAMPLE_RATE=0.2
```

> **Note:** `async_flush` does not help here: it only finishes the response before the client's `flush()`, and the default HTTP transport has nothing queued to flush. It is meant for a buffering transport - see [Async flush](configuration.md#async-flush).

---

## Custom Sentry SDK Options

If you need a Sentry SDK option that is not exposed as a first-class config key, use the `options` escape hatch:

```php
Bootstrap::init([
    'service' => 'my-service',
    'options' => [
        'max_breadcrumbs' => 50,
        'attach_stacktrace' => false,
    ],
]);
```

The `options` array is merged last, so keys here override any internally computed defaults (`before_send` and `before_send_transaction` are chained after the package's own instead - see [before_send](configuration.md#before_send-and-before_send_transaction)). Only include options supported by the `sentry/sentry` package. See the [Sentry PHP options reference](https://docs.sentry.io/platforms/php/configuration/options/).
