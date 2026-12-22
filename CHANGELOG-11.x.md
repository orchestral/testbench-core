# Changes for 11.x

This changelog references the relevant changes (bug and security fixes) done to `orchestra/testbench-core`.

## 11.8.1

Released: 2026-12-22

### Changes

* Support Collision 8.10 `--exactly` option in `package:test`.

## 11.8.0

Released: 2026-12-19

### Added

* Add `tokenize_for_parallel_testing()` function.

### Changes

* Use a database for each parallel testing process in `loadMigrationsFrom()`.
* Support closures as method parameter on `Define*` attributes.
* Use `PreventRequestForgery` instead of deprecated `ValidateCsrfToken`.
* Load the environment file consistently when running parallel tests.

## 11.7.1

Released: 2026-12-18

### Fixes

* Wait for `Orchestra\Testbench\Foundation\Process\RemoteWebServer` to release its port when stopping.

## 11.7.0

Released: 2026-12-11

### Added

* Add `Orchestra\Testbench\Foundation\Process\RemoteWebServer` class.
* Support closures as `$method` parameter on `Define`, `DefineDatabase`, `DefineEnvironment`, `DefineRoute` and `ResolvesLaravel` attributes (requires PHP 8.5).

### Changes

* Use `isRunningTestCase()` to detect test cases in `Orchestra\Testbench\Concerns\CreatesApplication` instead of checking for `PHPUnit\Framework\TestCase` instances.
* Conflict with `symfony/error-handler` versions incompatible with `symfony/http-kernel` 8.1.

### Fixes

* Refresh package discovery without deleting `bootstrap/cache/packages.php` first.

## 11.6.2

Released: 2026-12-01

### Fixes

* Use a cached services manifest for each parallel testing worker.

## 11.6.1

Released: 2026-11-11

### Changes

* Supports authenticating concurrency process result envelope to prevent task output injection introduced in Laravel Framework 13.40.0.

## 11.6.0

Released: 2026-10-08

### Added

* Add `Orchestra\Testbench\Attributes\WithCachedViews` attribute.
* Add `Orchestra\Testbench\PHPUnit\Assert` class.
* Add `Orchestra\Testbench\in_parallel_testing` function.

### Changes

* Supports for Laravel Framework 13.35.0.
* Supports for PHPUnit 13.4.0.
* Multiple parallel testing improvements.

### Fixes

* Fix memory leak in test suites caused by `laravel/prompts`.

## 11.5.0

Released: 2026-09-23

### Added

* Add `Orchestra\Testbench\Foundation\Env::flushState()` method and revert class deprecation.
* Add `Orchestra\Testbench\php_version_compare()` function.
* Allow `--pretend` options on relevant commands.

### Changes

* Supports for Laravel Framework 13.32.0.
* Experimental supports for PHP 8.6.

## 11.4.0

Released: 2026-08-07

### Changes

* Supports for Laravel Framework 13.23.0.
* Supports for PHPUnit 13.3.0.

## 11.3.6

Released: 2026-08-05

### Changes

* Update skeleton.

## 11.3.5

Released: 2026-06-23

### Changes

* Supports for PHPUnit 13.2.0.

## 11.3.4

Released: 2026-05-20

### Changes

* Supports for Laravel Framework 13.10.0.
* Update skeleton.

## 11.3.3

Released: 2026-05-14

### Changes

* Supports for Laravel Framework 13.9.0.
* Update skeleton.

## 11.3.2

Released: 2026-05-06

### Changes

* Supports for Laravel Framework 13.7.0.
* Requires `symfony/polyfill-php84` for `Pdo\Mysql` class on PHP 8.3 and below.
* Update skeleton.

## 11.3.1

Released: 2026-04-24

### Fixes

* Fix `Orchestra\Testbench\Attributes\WithConfig` shouldn't defer setting up framework configuration.

## 11.3.0

Released: 2026-04-23

### Changes

* Loads `Orchestra\Testbench\Attributes\WithConfig` after application has been booted to allow merging configuration via Service Provider by default. Use `defer: false` parameter to disable this.
* Update skeleton.

### Fixes

* Fix missing `--without-cache` option when using `package:test` command with `nunomaduro/collision` version `8.9.4+`.

## 11.2.1

Released: 2026-04-09

### Changes

* Add `flushState()` to `FormRequest` to reset global strict mode between tests.

## 11.2.0

Released: 2026-04-07

### Changes

* Supports PHPUnit 13.1.
* Removed no longer relevants `method_exists()` and `class_exists()` usage.

## 11.1.1

Released: 2026-03-31

### Changes

* Overrides `ServeCommand::trap()` method to use `TerminatingConsole`.

## 11.1.0

Released: 2026-03-24

### Changes

* Supports for Laravel Framework 13.1.1.
* Add `TESTBENCH_USER_MODEL` environment variable when running `serve` command.
* Utilise `Orchestra\Testbench\Foundation\Console\TerminatingConsole` when running `serve`.

## 11.0.1

Released: 2026-03-18

### Fixes

* Fix `--parallel` compatibility with `WithFixtures` trait.

## 11.0.0

Released: 2026-03-16

### Changes

* Update support for Laravel Framework v13.

### Removed

* Remove deprecated `Orchestra\Testbench\Foundation\Env` class.
* Remove deprecated `Orchestra\Testbench\Foundation\Console\Concerns\HandleTerminatingConsole` trait.
* Remove deprecated `Orchestra\Testbench\Foundation\Console\Actions\Action::pathLocation()` method.
* Remove deprecated `Orchestra\Testbench\laravel_migration_path()` function.
* Remove supports for deprecated annotations: 
  - `@define-env`
  - `@environment-setup`
  - `@define-db`
  - `@define-route`
