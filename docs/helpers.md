# Helper Methods

After `Bootstrap::init()` is called, these static methods are available to enrich Sentry events during request processing. All methods are safe no-ops if Sentry was not initialized (e.g., missing DSN or disabled).

---

## Bootstrap::setUser()

Sets the authenticated user context on the current Sentry scope.

```php
Bootstrap::setUser([
    'id'    => '123',
    'email' => 'user@example.com',
]);
```

The array is passed directly to `Sentry\State\Scope::setUser()`. Standard keys recognized by Sentry: `id`, `email`, `username`, `ip_address`, `segment`.

Use it wherever the user is known but no integration sets it - a CLI command acting for a user, or an API authenticated by a token in PSR-7 middleware. In Nette applications, `securityIntegration` already sets the `Nette\Security\User` for every request (see [Nette Integration](nette.md#security-integration)); when both are set and the Nette user is logged in, the integration's value is applied last, while the event is processed, and wins.

> **PII note:** Only call this method when `send_default_pii` is enabled and you have the appropriate legal/security justification. Email addresses and other personal identifiers are PII under GDPR.

---

## Bootstrap::tag()

Adds a single key-value tag to the current Sentry scope. Tags are indexed and searchable in the Sentry UI.

```php
Bootstrap::tag('request_id', 'abc-123');
Bootstrap::tag('workspace_id', '42');
```

Both arguments must be strings.

---

## Bootstrap::flush()

Flushes all queued Sentry events synchronously and waits up to the given timeout.

```php
Bootstrap::flush(2); // wait up to 2 seconds
```

**When to use:**
- CLI scripts, cron jobs, and workers that use a buffering transport - the process may exit or keep running without ever flushing
- After a `\Sentry\captureException()` call in a catch block when you want to guarantee delivery before re-throwing

With the default HTTP transport of SDK 4, events are sent while they are captured, so `flush()` returns immediately; calling it is harmless.

The `$timeoutSeconds` argument defaults to `2`. Set a higher value if your Sentry/GlitchTip endpoint is slow.

---

## Bootstrap::finishRequest()

Sends the response to the client and lets the PHP-FPM process continue (for example to finish slow work).

```php
Bootstrap::finishRequest();
// the client has the response; the process continues
```

It writes and closes the session first - PHP would otherwise save it only at the very end, so the client's next request could read a stale session - and calls `fastcgi_finish_request()` at most once per request. Use it instead of calling `fastcgi_finish_request()` directly; the `async_flush` shutdown handler then does not repeat it. Outside PHP-FPM it only closes the session. It works whether or not Sentry is initialized.

---

## Bootstrap::configureScope()

Provides direct access to the Sentry scope for arbitrary enrichment. The callback receives a `Sentry\State\Scope` instance.

```php
Bootstrap::configureScope(function (\Sentry\State\Scope $scope): void {
    $scope->setTag('tenant_id', '99');
    $scope->setExtra('feature_flags', ['new_ui' => true]);
    $scope->setContext('app', ['version' => '2.1.0']);
});
```

If Sentry was not initialized, the callback is not called.

---

## Context Provider

The `context_provider` config key accepts a callable that is invoked once during `Bootstrap::init()`, immediately after the core tags are set. Use it to add context that is known at initialization time.

```php
Bootstrap::init([
    'service' => 'my-service',
    'context_provider' => function (\Sentry\State\Scope $scope): void {
        $scope->setTag('workspace_id', getCurrentWorkspaceId());
        $scope->setExtra('request_id', generateRequestId());
    },
]);
```

If the `context_provider` callable throws, the exception is swallowed. This ensures that a broken context hook never prevents error reporting.

For context that is only available after initialization (e.g., after authentication), use `Bootstrap::configureScope()` or `Bootstrap::setUser()` instead.
