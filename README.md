# MichalPospiech Sentry

Opinionated Sentry bootstrap for plain PHP apps, legacy codebases, CLI scripts, cron jobs, workers, and Nette Framework applications.

If DSN is missing or Sentry is disabled, initialization becomes a safe no-op.

> This package continues the development of `esportscz/sentry` (versions up to 2.2.0), which was originally created by the same author and published under the MIT license. Since 3.0.0 it is published as `michalpospiech/sentry` with the `MichalPospiech\Sentry` namespace. See [Upgrading from esportscz/sentry](#upgrading-from-esportsczsentry).

## What This Package Provides

- One unified `Bootstrap::init()` for web + CLI (non-Nette).
- Common, consistent tags and metadata (`service`, `project`, `stack`, PHP info, git commit, memory limit).
- **Redaction of sensitive data** - passwords, tokens, auth headers and cookies in the request, extra data, contexts and breadcrumbs are sent as `[Filtered]`.
- **Optional async flush** - with a buffering transport on PHP-FPM, the HTTP response (and the session) is finished before Sentry flushes (`async_flush: true`).
- Configuration via environment variables, with optional per-key overrides in code.
- Safe `context_provider` hook - never blocks reporting if it throws.
- `flush()` helper for short-lived processes (CLI jobs, cron, workers).
- **Nette Framework integration** - DI extension, Tracy bridge, presenter/user/session enrichment, performance monitoring.
- **Tracy Bar panel** - real-time Sentry status, configuration overview, and captured events in the Tracy debug bar. Fully configurable via neon.

## Installation

```sh
composer require michalpospiech/sentry
```

## Quick Start

### Plain PHP

```php
use MichalPospiech\Sentry\Bootstrap;

Bootstrap::init([
    'service' => 'my-service', // treat as required
    'project' => 'my-project',
    'stack'   => 'php',
]);
```

### Nette

```neon
extensions:
    sentry: MichalPospiech\Sentry\Nette\SentryExtension

sentry:
    dsn: %env.SENTRY_DSN%
    service: my-service
    project: my-project
    stack: php
```

No PHP bootstrap changes needed - the extension handles initialization automatically.

## Documentation

- [Configuration Reference](docs/configuration.md) - all config keys, env vars, defaults, automatic tags
- [Nette Integration](docs/nette.md) - DI extension, Tracy bridge, Application/Security/Session integrations, performance monitoring
- [Helper Methods](docs/helpers.md) - `setUser`, `tag`, `flush`, `configureScope`, `context_provider`
- [Troubleshooting](docs/troubleshooting.md) - common issues, server saturation, timeout tuning
- [Examples](docs/examples.md) - full implementation examples for web, CLI, Nette, and worker

## Requirements

- PHP `^8.2` (tested on PHP 8.2, 8.3 and 8.4)
- `sentry/sentry ^4.19`

Nette integration requires `nette/di ^3.2`.

For PHP 7.2 - 8.1 use the 2.x line of `esportscz/sentry`.

## Versioning (SemVer)

- **MAJOR** - breaking API changes and/or a PHP version bump
- **MINOR** - backward-compatible features
- **PATCH** - backward-compatible bug fixes

See [CHANGELOG.md](CHANGELOG.md) for a full history of changes.

## Upgrading from esportscz/sentry

Version 3.0.0 changes the package name and the namespace and requires PHP 8.2+; configuration keys and behavior stay the same.

1. Replace the package:

   ```sh
   composer remove esportscz/sentry
   composer require michalpospiech/sentry
   ```

2. Replace the namespace `eSportsCZ\Sentry` with `MichalPospiech\Sentry` in your PHP code and neon configuration (e.g. `MichalPospiech\Sentry\Nette\SentryExtension`).

3. If you used the PHP 7.2 compatible Nette integration (`eSportsCZ\Sentry\Nette72\...`), switch to `MichalPospiech\Sentry\Nette\...` - the classes and neon options are the same.

## License

MIT - see [LICENSE](LICENSE).

## Contributing

Anyone can open a Pull Request. Please tag `@michalpospiech` as reviewer.
