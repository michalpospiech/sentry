# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`michalpospiech/sentry` is a Composer library (not an app): an opinionated Sentry bootstrap for plain PHP, CLI/cron/workers and Nette. Requires PHP `^8.2` and `sentry/sentry ^4.19`; Nette/Tracy packages are optional (`suggest`). If DSN is missing or Sentry is disabled, everything must stay a safe no-op. User-facing docs live in `README.md` (hub) and `docs/*.md`; keep them and `CHANGELOG.md` (Keep a Changelog + SemVer) in sync with behavior changes.

## Commands

```sh
composer install
composer cache        # recreates temp/ (required before tests/phpstan)

composer check        # phpcs + phpstan + tests
composer check:phpcs  # coding standard on src/ (composer check:phpcbf to autofix)
composer check:phpstan  # level 8, src/ + tests/
composer check:tests    # Nette Tester over tests/

# single test file
vendor/bin/tester -s -o console --temp temp tests/ConfigTest.php
```

Nette/Tracy packages are in `require-dev` for development and in `suggest` for users; the code must keep working without them (guarded by `class_exists` / `interface_exists`). A `Dockerfile`/`docker-compose.yml` (PHP 8.2) exists for local development.

CI (GitHub Actions, `.github/workflows/ci.yml`, on push to master and on pull requests; work is pushed straight to master, pull requests are not required) runs:
- PHPStan + tests on PHP 8.2, 8.3 and 8.4 (8.5 is blocked by `orisai/coding-standard`, which allows at most 8.4),
- tests on PHP 8.2 with `--prefer-lowest` dependencies (`sentry/sentry` 4.19, `nette/tester` 2.4, ...), so raise a lower bound in `composer.json` when code or tests need a newer API (e.g. a new SDK option exposed by `ConfigurationBuilder`),
- phpcs on PHP 8.4.

`check:tests` passes `-C` (use the system php.ini): Tester 2.4, installed by the lowest-deps job, otherwise runs `php -n`, and on CI runners that drops shared extensions such as `mbstring` and `tokenizer` (the Docker image has them built in, so this cannot be reproduced locally).

## Releases

The `version` field in `composer.json` drives releases: after all checks pass on a push to master, CI creates a git tag when it is higher than the latest `X.Y.Z` tag, skips when equal, and **fails when lower**. Right after the tag it publishes a GitHub Release titled with the version, whose notes are the matching `## [X.Y.Z]` section of `CHANGELOG.md` (generated notes when the section is missing). Packagist picks up the tag. A release = bump the `composer.json` version + move `[Unreleased]` in `CHANGELOG.md` to a new `## [X.Y.Z] - YYYY-MM-DD` section in the same commit. Tags have no `v` prefix.

## Architecture

Core (`src/`, namespace `MichalPospiech\Sentry`, all `final` with static API):

- `Config::buildOptions(array $config)` turns the package config array into raw Sentry SDK options. Every key falls back to env vars (`SENTRY_DSN`, `SENTRY_ENABLED`, `APP_ENV`/`SENTRY_ENVIRONMENT`, `SENTRY_SAMPLE_RATE`, `SENTRY_HTTP_TIMEOUT`, ...) when absent from the array. Returns `[]` when disabled or without DSN. Builds `before_send` / `before_send_transaction` (`drop_environments`, redaction via `Redactor`, recording captured events for the Tracy panel); the `options` key is merged last as raw SDK options overrides, except that a user `before_send` / `before_send_transaction` is chained after the package's callback instead of replacing it.
- `Bootstrap::init()` is idempotent: calls `Config::buildOptions()`, `Sentry\init()`, sets standard tags (`service`, `project`, `stack`, `php.version`, `sapi`, `url`, `git.commit`, `php.memory_limit`, `environment`, `release`, `server_name`), runs the `context_provider` callback (exceptions swallowed, must never block reporting) and with `async_flush: true` (off by default; SDK 4 sends events synchronously) registers a shutdown function that closes the session, calls `fastcgi_finish_request()` once (`Bootstrap::finishRequest()`) and flushes. `require_dsn: true` makes it throw `MissingDsnException` when enabled without a DSN. It also keeps static state (`$tags`, `$capturedEvents`) read by the Tracy panel.
- `ConfigurationBuilder` is a typed fluent builder for the raw Sentry SDK option surface, meant only for the `options` key. Package-specific keys (`service`, `project`, `async_flush`, ...) stay in the `Bootstrap::init()` array.

Nette integration lives in `src/Nette/` (`MichalPospiech\Sentry\Nette`), tests in `tests/Nette/`. `SentryExtension` (Nette DI) declares a schema mirroring `Bootstrap::init()` keys plus Nette-only switches (`captureMessages`, `captureLevels`, `applicationIntegration`, `securityIntegration`, `sessionIntegration`, `performanceMonitoring`, `tracyPanel`, `tracyPanelFields`, ...). Schema defaults are `null` so that in `afterCompile()` null values are stripped and `Bootstrap::init($config)` is emitted into the container's `initialize()`, keeping env var fallbacks working. It also wires `MultiLogger` (SentryLogger + original Tracy logger) as `Debugger::setLogger()` and, unless `autowireLogger: false`, autowires it for `Tracy\ILogger` instead of Tracy's own logger service (otherwise DI-injected loggers bypass Sentry), adds the `SentryPanel` to the Tracy bar, calls `enrich()` of the security and session integrations in `initialize()` right after `Bootstrap::init()` (they register lazy event processors, so requests outside `Nette\Application\Application` get the context too and nothing reads the user or session before an event exists), and hooks the application integration and performance monitor into `Application::$onRequest` / `$onError` / `$onShutdown`. Integrations register only when the related Nette class exists.

## Conventions

- Coding standard: `orisai/coding-standard` (8.2 ruleset) via `phpcs.xml`: tabs, `declare(strict_types = 1);`, explicit `use function` / `use const` imports, native types (`string|null` instead of `?string`), trailing commas in multiline calls.
- `SentryLogger::log()` / `MultiLogger::log()` must keep the `Tracy\ILogger::log()` signature.
- PHPStan 2 (level 8) analyses `src/` and `tests/` with `nette/phpstan-rules`, which narrows types after `Tester\Assert` calls (`notNull()`, `type()`, ...); `checkMissingCallableSignature` is off because the SDK declares its callback options as plain `callable`. In tests, read private SDK state with `Closure::bind(fn () => $this->x, $object, Foo::class)()` (PHPStan understands it, unlike `Assert::with()`) and check "must not throw" with `Assert::noError()` instead of `Assert::true(true)`.
- Tests use Nette Tester (`Tester\TestCase`, `Assert`), each file requires `tests/bootstrap.php` and ends with `(new XTest())->run();`. Hub/logger stubs live in `tests/Stub/`. Tests that touch env vars clear them first (see `ConfigTest::clearEnv()`).
