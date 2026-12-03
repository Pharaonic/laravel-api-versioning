## Upgrade Guide

### From 12.1 to 12.2

12.2.0 changes one behavior and renames two public names; code written for 12.0 and 12.1 keeps working.

- **Translated error responses:** Laravel's own rendering of `ApiVersionException` now uses the message of the application locale. With `en` the response is exactly the same as before; with `ar` it is the Arabic line, and an application that overrides a line in `lang/vendor/api-versioning` gets its own line. `getMessage()` and your logs stay in English, error codes and statuses do not change, and an exception handler that renders its own format is not affected. To keep English responses in every locale, render the exception in your handler with `$e->getMessage()` (see [Errors](#errors)).
- **Renamed trait:** resources need no trait on this line (`whenVersion()` is a `JsonResource` macro). A resource that uses one should use `ApiVersionable` instead of `InteractsWithApiVersion`; the old name still works and is deprecated:

  ```php
  use Pharaonic\Laravel\ApiVersioning\Concerns\InteractsWithApiVersion; // 12.0, deprecated
  use Pharaonic\Laravel\ApiVersioning\Concerns\ApiVersionable;         // 12.2
  ```

- **Moved class:** `Version` is now `Pharaonic\Laravel\ApiVersioning\ValueObjects\Version`. The old name is the same class, so type declarations and `instanceof` keep working; it is deprecated:

  ```php
  use Pharaonic\Laravel\ApiVersioning\Version;              // 12.0, deprecated
  use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version; // 12.2
  ```

- **New:** the `ApiVersions` and `VersionedResources` facades and the `api_versions()` and `versioned_resources()` helpers, see [API Reference](#api-reference).

The deprecated names stay for the whole 12.x line. Nothing else needs to change: configuration, translations and published files keep working.

### From 12.0 to 12.1

12.1.0 adds translated error messages (`localizedMessage()`) and the `api-versioning-translations` publish tag. No change is needed.

### Between Laravel Lines

Every Laravel major has its own line (`6.x` for Laravel 6 … `13.x` for Laravel 13) with the same package code. When you upgrade Laravel, require the line of the new major, for example on Laravel 13:

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-api-versioning:^13.0
```

From Laravel 9, `JsonResource` is macroable and `whenVersion()` works without the trait; keeping it is harmless.
