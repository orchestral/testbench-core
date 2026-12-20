# Changes for 9.x

This changelog references the relevant changes (bug and security fixes) done to `orchestra/testbench-core`.

## 9.26.0

Released: 2026-12-19

### Added

* Add `tokenize_for_parallel_testing()` function.

### Changes

* Use a database for each parallel testing process in `loadMigrationsFrom()`.
* Support closures as method parameter on `Define*` attributes.
* Load the environment file consistently when running parallel tests.

## 9.25.2

Released: 2026-12-18

### Fixes

* Wait for `Orchestra\Testbench\Foundation\Process\RemoteWebServer` to release its port when stopping.

## 9.25.1

Released: 2026-12-11

### Fixes

* Fix `Orchestra\Testbench\Foundation\Process\RemoteWebServer` accessing the protected `$process` property on `Orchestra\Testbench\Foundation\Process\ProcessDecorator`, which is now `public readonly`.

## 9.25.0

Released: 2026-12-11

### Added

* Add `Orchestra\Testbench\Foundation\Process\RemoteWebServer` class.

### Changes

* Use `isRunningTestCase()` to detect test cases in `Orchestra\Testbench\Concerns\CreatesApplication` instead of checking for `PHPUnit\Framework\TestCase` instances.

### Fixes

* Refresh package discovery without deleting `bootstrap/cache/packages.php` first.

## 9.24.1

Released: 2026-12-01

### Fixes

* Use a cached services manifest for each parallel testing worker.

## 9.24.0

Released: 2026-10-08

### Added

* Add `Orchestra\Testbench\Attributes\WithCachedViews` attribute.
* Add `Orchestra\Testbench\PHPUnit\Assert` class.
* Add `Orchestra\Testbench\in_parallel_testing` function.

### Changes

* Multiple parallel testing improvements.

### Fixes

* Fix memory leak in test suites caused by `laravel/prompts`.

## 9.23.0

Released: 2026-09-23

### Added

* Add `Orchestra\Testbench\Foundation\Env::flushState()` method and revert class deprecation.
* Add `Orchestra\Testbench\php_version_compare()` function.
* Allow `--pretend` options on relevant commands.

## 9.22.1

Released: 2026-04-24

### Fixes

* Fix `Orchestra\Testbench\Attributes\WithConfig` shouldn't defer setting up framework configuration.

## 9.22.0

Released: 2026-04-23

### Changes

* Loads `Orchestra\Testbench\Attributes\WithConfig` after application has been booted to allow merging configuration via Service Provider by default. Use `defer: false` parameter to disable this.

### Fixes

* Fix missing `--without-cache` option when using `package:test` command with `nunomaduro/collision` version `8.9.4+`.

## 9.21.1

Released: 2026-03-31

### Changes

* Overrides `ServeCommand::trap()` method to use `TerminatingConsole`.

## 9.21.0

Released: 2026-03-24

### Changes

* Add `TESTBENCH_USER_MODEL` environment variable when running `serve` command.
* Utilise `Orchestra\Testbench\Foundation\Console\TerminatingConsole` when running `serve`.

## 9.20.0

Released: 2026-03-18

### Changes

* Supports for Laravel Framework 11.50.0.

### Fixes

* Fix `--parallel` compatibility with `WithFixtures` trait.

## 9.19.0

Released: 2026-03-16

### Changes

* Run seeder when `testbench.yaml` configured with `seeders: true`.
* Use predefined `$__filename` to resolve original PestPHP's testCase file.

### Fixes

* Fix `#[UsesVendor]` attribute fails due to unbooted application, causing `BindingResolutionException` to be thrown.

## 9.18.1

Released: 2026-01-28

### Changes

* Supports PHPUnit 12.4 and 12.5.

## 9.18.0

Released: 2026-01-12

### Added

* Add `Orchestra\Testbench\package_version_compare()` function.
* Add `Orchestra\Testbench\Concerns\WithFixtures` to automatically loads fixtures file for test.

### Changes

* Use `Orchestra\Sidekick\package_path()` for better root package path detection.

## 9.17.0

Released: 2025-10-14

### Changes

* Support disabling Laravel default service providers.
* Flush `Illuminate\Support\Str` states via during test teardown.

## 9.16.3

Released: 2025-09-03

### Added

* Add `Orchestra\Testbench\uses_default_skeleton()` function.
* Supports flushing `Illuminate\Validator\Validator` state.

### Fixes

* fix loading framework configuration for `laravel/framework` repository.

## 9.16.2

Released: 2025-09-03

### Added

* Added `Orchestra\Testbench\bail()` function to allow using `exit()` on `pnctl` enabled tests.

### Changes

* Ability to merge Framework configurations when using custom skeleton.

## 9.16.1

Released: 2025-09-01

### Added

* Added `Orchestra\Testbench\terminate()` function to allow using `exit()` on `pnctl` enabled tests.

## 9.16.0

Released: 2025-08-12

### Changes

* Supports for Laravel Framework 11.45.2 or above (fixed integration with PHPUnit 12.3.4).
* Supports PHPUnit 12.2 and 12.3.
* Remove temporary SQLite database files available via `journal_mode` configuration.
* Convert `Collection::make()` to `new Collection()`.

## 9.15.0

Released: 2025-06-08

### Changes

* `Orchestra\Foundation\Env` now extends `Orchestra\Sidekick\Env`.

## 9.14.0

Released: 2025-05-12

### Changes

* `Orchestra\Testbench\PHPUnit\TestCase` now implements `Orchestra\Testbench\Concerns\InteractsWithMockery`.

### Fixes

* Fix handling deprecations logging when logger is not not available when running tests.

## 9.13.3

Released: 2025-04-27

### Changes

* Supports for Laravel Framework 11.44.7.
* Flush `Illuminate\Database\Eloquent\Model` states between tests.

## 9.13.2

Released: 2025-02-24

### Changes

* Supports for Laravel Framework 11.44.5.

## 9.13.1

Released: 2025-02-24

### Changes

* Supports for Laravel Framework 11.44.3.

## 9.13.0

Released: 2025-04-06

### Added

* Add ability to pass `Closure` to `Orchestra\Testbench\remote()` function.

### Changes

* Add support for PHPUnit 12.1.
* Refactor `Orchestra\Testbench\remote()` function to use `Orchestra\Testbench\Foundation\Process\RemoteCommand`.
* Rename `TESTBENCH_ENVIRONMENT_FILE_USING` to `TESTBENCH_ENVIRONMENT_FILE_USING` (internal environment variable).

## 9.12.0

Released: 2025-03-06

### Added

* Added `resolvePhpUnitTestClassName()` and `resolvePhpUnitTestMethodName()` to `Orchestra\Testbench\Concerns\InteractsWithPHPUnit` trait.

### Changes

* Allows `usesTestingFeature()` to register attribute directly on test method.
* Improves `vendor` detection on the default skeleton.
* Utilise `Orchestra\Sidekick\is_symlink()` function instead of `is_link()` to improves support on Windows.
* Use `::class` instead of `get_class()`.
* Delete `vendor` symlink via `package:purge-skeleton` command.

### Fixes

* Fix static variable via `Orchestra\Testbench\Attributes\UsesVendor::beforeEach()` method.

### Deprecate

* Deprecate following PHPUnit annotations:
  - `@environment-setup`
  - `@define-env`
  - `@define-database`
  - `@define-route`

## 9.11.2

Released: 2025-03-03

### Fixes

* Fix `Orchestra\Testbench\Attributes\UsesVendor` causes IoC Container to be out of sync.

## 9.11.1

Released: 2025-02-25

### Changes

* Supports for Laravel Framework 11.44.0.

## 9.11.0

Released: 2025-02-19

### Added

* Use `orchestra/sidekick`.
* Implements `Illuminate\Foundation\Testing\Concerns\InteractsWithViews`.

### Changes

* Supports for Laravel Framework 11.43.0.

### Deprecated

* Re-add deprecated `getBasePath()` method pending removal in Testbench 10.0.

## 9.10.0

Released: 2025-02-15

### Added

* Add `Orchestra\Testbench\Concerns\CreatesApplication::resolveApplicationFacades()` method.
* Add `Orchestra\Testbench\Concerns\CreatesApplication::getApplicationBasePath()` method as replacement to `Orchestra\Testbench\Concerns\CreatesApplication::getBasePath()`.
* Add `Orchestra\Testbench\Foundation\Application::deleteVendorSymlink()` method.

### Changes

* Dynamically resolve workbench namespace for `discover.factories`.
* Clear `vendor` symlink when terminating Testbench CLI.
* Update `config/database.php` skeleton file.

## 9.9.4

Released: 2025-02-07

### Changes

* Bump minimum support for PHPUnit 12 to `12.0.1`.

## 9.9.3

Released: 2025-02-02

### Changes

* Add support for PHPUnit 12.0.
* Flush `Illuminate\Database\Schema\Builder` static properties state.

## 9.9.2

Released: 2025-01-22

### Changes

* Update `config/filesystems.php` configuration file.

## 9.9.1

Released: 2025-01-07

### Fixes

* Fix `Orchestra\Testbench\Workbench\Workbench::applicationUserModel()` to detect `App\Models\User`.
* Fix authentication route registrations from being loaded with `auth: false` configuration when executed Testbench CLI.

## 9.9.0

Released: 2024-12-24

### Added

* Add ability to symlink directory in from skeleton to package.

### Changes

* Use `realpath()` on `vendor:publish` output.

## 9.8.2

Released: 2024-12-19

### Changes

* Add `Orchestra\Testbench\Workbench\Workbench::flushCachedClassAndNamespaces()` to flush cached namespaces and classes during installation.

## 9.8.1

Released: 2024-12-18

### Changes

* Update skeleton to match v11.5.0.

## 9.8.0

Released: 2024-12-15

### Added

* Added `Orchestra\Testbench\transform_realpath_to_relative()` function.
* Override Laravel's `vendor:publish` command.

### Changes

* Add `$force` parameter to `Orchestra\Testbench\Workbench\Workbench::detectNamespace()` method.

## 9.7.3

Released: 2024-12-14

### Fixes

* Fixes database seeding using `Orchestra\Testbench\Concerns\WithWorkbench` and `Illuminate\Foundation\Testing\RefreshDatabase`.

## 9.7.2

Released: 2024-12-06

### Fixes

* Fixes `Orchestra\Testbench\phpunit_version_compare()` function on PHPUnit (dev).

## 9.7.1

Released: 2024-12-05

### Changes

* Add support for PHPUnit 11.5.

### Fixes

* Fixes `usesSqliteInMemoryDatabaseConnection()` to be able to handled named in-memory SQLite connections.

## 9.7.0

Released: 2024-12-01

### Added

* Added ability to detect Workbench namespace via `Orchestra\Testbench\Workbench\Workbench::detectNamespace()` method.
* Added ability to detect the default user model via `Orchestra\Testbench\Workbench\Workbench::applicationUserModel()` method.
* Added support for authentication routes within Workbench by configurating `workbench.auth` config to `true`.
* Added new `package:sync-skeleton` command.

### Changes

* Testbench Dusk integration improvements:
  - Refactor `Orchestra\Testbench\Bootstrap\LoadConfiguration` and `Orchestra\Testbench\Bootstrap\LoadConfigurationWithWorkbench` to allow being extended by Testbench Dusk.
  - Refactor `Orchestra\Testbench\Console\Commander`.
* Add `$tty` parameter to `Orchestra\Testbench\remote()` function.
* Refactor `Orchestra\Testbench\Foundation\Bootstrap\CreateVendorSymlink` class and mark it as `@api`.
* Add `$backupExistingFile` and `$resetOnTerminating` parameter to following methods in `Orchestra\Testbench\Foundation\Console\Concerns\CopyTestbenchFiles` trait:
  - `copyTestbenchConfigurationFile()`
  - `copyTestbenchDotEnvFile()`
* Supports `laravel/serializable-closure` v2.

### Deprecated

* Deprecate `Orchestra\Testbench\Foundation\Console\Concerns\HandleTerminatingConsole` trait, use `Orchestra\Testbench\Foundation\Console\TerminatingConsole` class instead.

## 9.6.4

Released: 2024-12-06

### Fixes

* Fixes `Orchestra\Testbench\phpunit_version_compare()` function on PHPUnit (dev).

## 9.6.3

Released: 2024-12-05

### Changes

* Add support for PHPUnit 11.5.

### Fixes

* Fixes `usesSqliteInMemoryDatabaseConnection()` to be able to handled named in-memory SQLite connections.

## 9.6.2

Released: 2024-11-21

### Fixes

* Fixes `route:cache` when `health: true` configured using `testbench.yaml`.

## 9.6.1

Released: 2024-11-20

### Fixes

* Fixes compatibility with Laravel Framework v11.33.0.

## 9.6.0

Released: 2024-11-18

### Added

* Added `Orchestra\Testbench\Foundation\Bootstrap\DeleteVendorSymlink` class.
* Added `Orchestra\Testbench\Concerns\InteractsWithMockery` trait.
* Added `--database` option to `package:create-sqlite-db` command.
* Added `--database` and `--all` options to `package:drop-sqlite-db` command.
* Added `Orchestra\Testbench\php_binary()` function.
* Allows `laravel/serializable-closure` 2.
* Added draft support for PHP 8.4.

## 9.5.6

Released: 2024-10-31

### Fixed

* Fixed `#[WithMigration('queue')]` should load the default migrations.

## 9.5.5

Released: 2024-10-25

### Changes

* Ensure database directory exists when running `package:create-sqlite-db`.
* Allow configuring `PHP_CLI_SERVER_WORKERS` via Composer Script.

## 9.5.4

Released: 2024-10-24

### Changes

* Improves `CTRL+C` and `CTRL+BREAK` supports on Windows without `pcntl` extension.
* `Orchestra\Testbench\Foundation\Console\Actions\GeneratesFile` should be able to handle `$from` and `$to` when given as `false` or `null`.

## 9.5.3

Released: 2024-10-06

### Fixes

*  Prevent seeder from being executed when `shouldSeed()` exists and return `false`.

## 9.5.2

Released: 2024-10-05

### Changes

* Listen to `SIGHUP`, `SIGUSR1`, and `SIGUSR2` signals via Testbench CLI.

### Fixes

* Fixes Testbench CLI signals via `serve` command to reset published `.env` and `testbench.yaml`.

## 9.5.1

Released: 2025-09-25

### Changes

* Update `config/concurrency.php` configuration file.

## 9.5.0

Released: 2024-09-23

### Added

* Added `Orchestra\Testbench\Attributes\RequiresDatabase` attribute class.
* Added `markTestSkippedWhen()` and `markTestSkippedUnless()` assertion helper to conditionally handle `markTestSkipped()`.
* Added `Orchestra\Testbench\default_migration_path()` helper function.
* Added `Orchestra\Testbench\laravel_vendor_exists()` helper function.
* Allows TestCase to inherit Attributes defined on parent TestCase by @BlackLanzer in #233.

### Changes

* Allow Testbench to delete `vendor` symlink directory if it was created while running tests.

### Fixes

* Fixes `view.paths` configuration not being updated to include `workbench/resources/views` due to IoC booting sequence.

### Deprecated

* Deprecated `Orchestra\Testbench\laravel_migration_path()`, use `default_migration_path()` instead.

<!--

#### New Contributors
* @BlackLanzer made their first contribution in https://github.com/orchestral/testbench-core/pull/233
-->

## 9.4.1

Released: 2024-09-12

### Changes

* Add `concurrency.php` configuration based on Laravel Framework 11.23.

## 9.4.0

Released: 2024-08-26

### Added

* Added `artisan` binary to Laravel skeleton.
* Added `Orchestra\Testbench\join_paths()` function.
* Added `Orchestra\Testbench\Attributes\UsesVendor` attribute class.
* Added `defineStashRoutes()` method to register adhoc route for test.

### Changes

* Improvements to `Orchestra\Testbench\default_skeleton_path()`, `Orchestra\Testbench\package_path()`, and `Orchestra\Testbench\workbench_path()` usage based on new `Orchestra\Testbench\join_paths()` function.

## 9.3.0

Released: 2024-08-14

### Changes

* Update `Orchestra\Testbench\Foundation\Console\Actions\GeneratesFile` to remove `.gitkeep` file when directory contain one or more files.
* Code Improvements.

## 9.2.3

Released: 2024-06-28

### Changes

* Add support for PHPUnit 11.3 by @kayw-geek in [#220](https://github.com/orchestral/testbench-core/pull/220).

<!--
#### New Contributors
* @kayw-geek made their first contribution in https://github.com/orchestral/testbench-core/pull/220
-->

## 9.2.2

Released: 2024-07-19

### Fixes

* Fixes `InteractsWithPublishedFiles` should only flush published files within `database/migrations` directory.

## 9.2.1

Released: 2024-07-13

### Changes

* Change `resolveApplicationResolvingCallback()` method visibility from `private` to `protected`.

## 9.2.0

Released: 2024-07-13

### Added

* Added new attributes:
    - `Orchestra\Testbench\Attributes\ResolvesLaravel`
    - `Orchestra\Testbench\Attributes\UsesFrameworkConfiguration`
* Allows to discover `factories` using Workbench to map `Workbench\App\Models` to `Workbench\Database\Factories` classes.
* Allows to auto discover console command classes from `workbench/app/Console/Commands`.

### Changes

* Bump minimum support to Laravel Framework v11.11.
* Implements `JsonSerializable` to `Orchestra\Testbench\Foundation\UndefinedValue`.
* Update skeleton to use `workbench` as default environment value.
* Allow `Orchestra\Testbench\Attributes\Define` and `Orchestra\Testbench\Attributes\DefineEnvironment` to be used on the class level by [@danjohnson95](https://github.com/danjohnson95)

### Fixes

* Ensure `usesTestingFeature()` attribute registration is loaded before class attributes instead of method attributes.

## 9.1.9

Released: 2024-07-10

### Changes

* Update skeleton to match v11.1.3.
* Includes `server.php` improvements from Laravel Framework 11.14.

## 9.1.8

Released: 2024-06-28

### Changes

* Add support for PHPUnit 11.2.

## 9.1.7

Released: 2024-06-26

### Fixes

* Fixes `overrideApplicationAliases()` and `overrideApplicationProviders()` unable to override packages aliases or providers.

## 9.1.6

Released: 2024-06-10

### Changes

* Defer setting default Rate Limiter until `cache.store` is resolved.

## 9.1.5

Released: 2024-06-10

### Changes

* Fallback `app.providers` using `Illuminate\Support\DefaultProviders` when the configuration return `null`.

## 9.1.4

Released: 2024-06-06

### Changes

* Allow `$latestResponse` static property to be optional.

## 9.1.3

Released: 2024-06-04

### Fixes

* Fixes `Orchestra\Testbench\Workench\Workbench::applicationExceptionHandler()` usage to detect `Workbench\App\Exceptions\Handler` class.
* Fixes `Orchestra\Testbench\Console\Kernel` and `Orchestra\Testbench\Foundation\Console\Kernel` unable to discover commands.

## 9.1.2

Released: 2024-06-01

### Fixes

* Fixes `Orchestra\Testbench\Attributes\RequiresLaravel` attribute usage.

## 9.1.1

Released: 2024-05-23

### Changes

* Utilise `Orchestra\Testbench\package_path()` function instead of `TESTBENCH_WORKING_PATH` constant.
* Update configuration to match Laravel Framework v11.8.0.

## 9.1.0

Released: 2024-05-21

### Changes

* Uses `TESTBENCH_WORKING_PATH` from environment variable before fallback to `getcwd()`.
* PHPStan Improvements.

## 9.0.16

Released: 2024-05-09

### Changes

* Update skeleton to match v11.0.7.

## 9.0.15

Released: 2024-04-24

### Changes

* Add support for PHPUnit 11.1.

## 9.0.14

Released: 2024-04-21

### Fixes

* Fixes routing registration using macro with Workbench.

## 9.0.13

Released: 2024-04-16

### Fixes

* Fixes `serve` command.

## 9.0.12

Released: 2024-04-13

### Changes

* Allows `Orchestra\Testbench\remote` to accept `$env` with either `array` or `string`.
* Includes `TESTBENCH_PACKAGE_REMOTE=true` when running command using `Orchestra\Testbench\remote`.

### Fixes

* Fixes `runningInUnitTests()` returning `true` when not running tests via Testbench CLI.

## 9.0.11

Released: 2024-04-08

### Changes

* Flush Static Improvements.
* Revert setting `workbench` environment variable when Testbench CLI is used outside of testing. 

## 9.0.10

Released: 2024-04-05

### Fixes

* Fixes `runningInUnitTests()` returning `true` when not running tests via Testbench CLI.

## 9.0.9

Released: 2024-03-27

### Fixes

* Force reset `RefreshDatabaseState` when using `LazilyRefreshDatabase` with SQLite `:in-memory:` database connections.

## 9.0.8

Released: 2024-03-26

### Changes

* Add support for `HASH_VERIFY` environment variables.

## 9.0.7

Released: 2024-03-25

### Fixes

* Fixes `RefreshDatabase` to be executed on `tearDown()` only limited when ad-hoc migrations was added during test.

## 9.0.6

Released: 2024-03-19

### Changes

* Run `ResetRefreshDatabaseState` via `tearDownTheTestEnvironmentUsingTestCase()` method.

### Fixes

* Fixes `beforeApplicationDestroyed()` usage on `loadLaravelMigrations()` method.

## 9.0.5

Released: 2024-03-19

### Fixes

* Fixes `RefreshDatabase` usage does not reset the database migrations between tests.

## 9.0.4

Released: 2024-03-18

### Changes

* Check against `RefreshDatabaseState::$migrated` and `RefreshDatabaseState::$lazilyRefreshed` before loading migration paths to the instance of `migrator`.
* Update skeleton to match v11.0.3.

### Fixes

* Fixes `class_implements()` should only be executed if the Attribute class exists.

## 9.0.3

Released: 2024-03-14

### Changes

* Revert default skeleton database collations to `utf8mb4_unicode_ci`.

## 9.0.2

Released: 2024-03-14

### Fixes

* Testbench CLI should prioritize application kernels defined via `bootstrap/app.php` when configured using a custom skeleton.

## 9.0.1

Released: 2024-03-13

### Added

* Added `usesRefreshDatabaseTestingConcern()` helper method to `Orchestra\Testbench\Concerns\InteractsWithTestCase` trait.

### Changes

* Bump minimum `laravel/framework` to `11.0.3`.

## 9.0.0

Released: 2024-03-12

### Added

* Added support for PHPUnit 11.
* Added new `Orchestra\Testbench\Concerns\WithLaravelBootstrapFile` trait.
* Added `Orchestra\Testbench\Attributes\RequiresLaravel` attribute.
* Added `Orchestra\Testbench\load_migration_paths()` function.

### Changes

* Update support for Laravel Framework v11.
* Increase minimum PHP version to 8.2 and above (tested with 8.2 and 8.3).
* Validate `MYSQL_*`, `MSSQL_*`, `SQLITE_*` and `POSTGRES_*` environment variables before trying to override the configuration values.

### Deprecated

* Deprecate `Orchestra\Testbench\Concerns\HandlesAnnotations` in line with PHPUnit removal support for meta-comment support using annotation.

### Removed

* Remove deprecated `Orchestra\Testbench\Concerns\Database\HandlesConnections` trait.
* Removed deprecated `create-sqlite-db` and `drop-sqlite-db` standalone commands.
