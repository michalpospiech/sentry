# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`michalpospiech/sentry` is a Composer library (not an app): an opinionated Sentry bootstrap for plain PHP, CLI/cron/workers and Nette. Requires PHP `^8.2` and `sentry/sentry ^4.0`; Nette/Tracy packages are optional (`suggest`). If DSN is missing or Sentry is disabled, everything must stay a safe no-op. User-facing docs live in `README.md` (hub) and `docs/*.md`; keep them and `CHANGELOG.md` (Keep a Changelog + SemVer) in sync with behavior changes.

## Commands

```sh
composer install
composer cache        # recreates temp/ (required before tests/phpstan)

composer check        # phpcs + phpstan + tests
composer check:phpcs  # coding standard on src/ (composer check:phpcbf to autofix)
composer check:phpstan  # level 8
composer check:tests    # Nette Tester over tests/

# single test file
vendor/bin/tester -s -o console --temp temp tests/ConfigTest.php
```

Nette/Tracy packages are in `require-dev` for development and in `suggest` for users; the code must keep working without them (guarded by `class_exists` / `interface_exists`). A `Dockerfile`/`docker-compose.yml` (PHP 8.2) exists for local development.

CI (GitHub Actions, `.github/workflows/ci.yml`, on push to master and on pull requests) runs PHPStan and tests on PHP 8.2 and 8.4 and phpcs on 8.2. After checks pass on master, CI tags a release from the `version` field in `composer.json`, so a release means bumping that version (it must not be lower than the latest tag).

## Architecture

Core (`src/`, namespace `MichalPospiech\Sentry`, all `final` with static API):

- `Config::buildOptions(array $config)` turns the package config array into raw Sentry SDK options. Every key falls back to env vars (`SENTRY_DSN`, `SENTRY_ENABLED`, `APP_ENV`/`SENTRY_ENVIRONMENT`, `SENTRY_SAMPLE_RATE`, `SENTRY_HTTP_TIMEOUT`, ...) when absent from the array. Returns `[]` when disabled or without DSN. Builds the `before_send` closure (key redaction, `drop_environments`, recording captured events). The `options` key is merged last as raw SDK options overrides.
- `Bootstrap::init()` is idempotent: calls `Config::buildOptions()`, `Sentry\init()`, sets standard tags (`service`, `project`, `stack`, `php.version`, `sapi`, `url`, `git.commit`, `php.memory_limit`, `environment`, `release`, `server_name`), runs the `context_provider` callback (exceptions swallowed, must never block reporting) and by default registers a shutdown function that calls `fastcgi_finish_request()` then flushes (async flush). It also keeps static state (`$tags`, `$capturedEvents`) read by the Tracy panel.
- `ConfigurationBuilder` is a typed fluent builder for the raw Sentry SDK option surface, meant only for the `options` key. Package-specific keys (`service`, `project`, `async_flush`, ...) stay in the `Bootstrap::init()` array.

Nette integration lives in `src/Nette/` (`MichalPospiech\Sentry\Nette`), tests in `tests/Nette/`. `SentryExtension` (Nette DI) declares a schema mirroring `Bootstrap::init()` keys plus Nette-only switches (`captureMessages`, `captureLevels`, `applicationIntegration`, `securityIntegration`, `sessionIntegration`, `performanceMonitoring`, `tracyPanel`, `tracyPanelFields`, ...). Schema defaults are `null` so that in `afterCompile()` null values are stripped and `Bootstrap::init($config)` is emitted into the container's `initialize()`, keeping env var fallbacks working. It also wires `MultiLogger` (SentryLogger + original Tracy logger) as `Debugger::setLogger()` and, unless `autowireLogger: false`, autowires it for `Tracy\ILogger` instead of Tracy's own logger service (otherwise DI-injected loggers bypass Sentry), adds the `SentryPanel` to the Tracy bar, and hooks integrations into `Application::$onRequest` / `$onError` / `$onShutdown`. Integrations register only when the related Nette class exists.

## Conventions

- Coding standard: `orisai/coding-standard` (8.2 ruleset) via `phpcs.xml`: tabs, `declare(strict_types = 1);`, explicit `use function` / `use const` imports, native types (`string|null` instead of `?string`), trailing commas in multiline calls.
- `SentryLogger::log()` / `MultiLogger::log()` must keep the `Tracy\ILogger::log()` signature.
- Tests use Nette Tester (`Tester\TestCase`, `Assert`), each file requires `tests/bootstrap.php` and ends with `(new XTest())->run();`. Hub/logger stubs live in `tests/Stub/`. Tests that touch env vars clear them first (see `ConfigTest::clearEnv()`).
