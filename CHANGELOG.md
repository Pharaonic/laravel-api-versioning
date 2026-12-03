# Changelog

All notable changes to this project are documented here.

## 13.2.0 - Unreleased

### Added

- `ApiVersions` and `VersionedResources` facades and the `api_versions()` and `versioned_resources()` helpers, resolving the same singletons as dependency injection.
- `Concerns\ApiVersionable`, the canonical name of the trait that adds `whenVersion()` to a resource.
- `ValueObjects\Version`, the canonical name of `Version`.
- A complete minimal example, HTTP request and response examples for errors and lifecycle headers, and an upgrade guide in the documentation.

### Changed

- Laravel's own rendering of `ApiVersionException` uses the message of the application locale (`api-versioning::messages`). English responses are unchanged; `getMessage()` and logs stay English; custom exception handlers are not affected.
- The build workflow runs staged validation, style, analysis, tests, security audit and archive verification with a final quality gate, and pins third-party actions by commit SHA.
- The Laravel Boost guideline and `api-versioning-development` skill use the new names and describe the facades, helpers and translated rendering. The AI Ready docs say which Boost installs what: Boost 2 installs the guideline and the skill on Laravel 13.
- `laravel/boost` is a development dependency, and a test checks that Boost discovers the package's guideline and skill in an application.

### Deprecated

- `Concerns\InteractsWithApiVersion`: use `Concerns\ApiVersionable`. It keeps working on every 13.x release.
- `Pharaonic\Laravel\ApiVersioning\Version`: use `Pharaonic\Laravel\ApiVersioning\ValueObjects\Version`. It is the same class and keeps working on every 13.x release.

### Fixed

- The `Sunset` example of a `sunset-announced` version in the lifecycle documentation showed another version's date.

## 13.1.0 - 2026-11-25

### Added

- Translated error messages in the `api-versioning` namespace, English and Arabic, published with the `api-versioning-translations` tag, and `ApiVersionException::localizedMessage()` to send them in your own error format. `getMessage()`, Laravel's default rendering and error codes stay the same.

## 13.0.2 - 2026-11-23

### Changed

- The package page and the docs overview show nine feature cards, adding predictable errors and registration checks, so every row is full. No code changes.

## 13.0.1 - 2026-11-23

### Changed

- The package page and the docs overview show that the package is AI ready, with the Laravel Boost badge, callout and feature card. No code changes.

## 13.0.0 - 2026-11-23

### Compatibility

- Laravel 13 on PHP 8.3, 8.4 and 8.5.
- The same API and behavior as 12.0.0, including the Laravel Boost resources.

## 12.0.0 - 2026-11-23

### Compatibility

- Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5.
- The same API and behavior as 11.0.0, including the Laravel Boost resources.

## 11.0.0 - 2026-11-23

### Compatibility

- Laravel 11 on PHP 8.2, 8.3 and 8.4.
- The same API and behavior as 10.0.0, including the Laravel Boost resources.

## 10.0.0 - 2026-11-23

### Added

- Laravel Boost resources: a guideline and the `api-versioning-development` skill, so coding agents in applications that use Boost learn the package.

### Compatibility

- Laravel 10 on PHP 8.1, 8.2 and 8.3.
- The same API and behavior as 9.0.0.

## 9.0.0 - 2026-11-23

### Compatibility

- Laravel 9 on PHP 8.0, 8.1 and 8.2.
- The same API and behavior as 8.0.0.
- `whenVersion()` is also a `JsonResource` macro, so resources no longer need the `InteractsWithApiVersion` trait; resources that use it keep working.

## 8.0.0 - 2026-11-23

### Compatibility

- Laravel 8.75+ on PHP 8.0 and 8.1.
- The same API and behavior as 7.0.0.
- Versioned routes and version controllers work with `php artisan route:cache`.

## 7.0.0 - 2026-11-23

### Compatibility

- Laravel 7.30+ on PHP 8.0.
- The same API and behavior as 6.0.0.
- Version-specific controllers work with Laravel 7's scoped bindings (`{part:slug}`) and its compiled route cache.

## 6.0.0 - 2026-11-23

### Added

- `Route::version()`, `Route::versions()`, `Route::sinceVersion()` and `Route::untilVersion()` group registrars that keep Laravel's own prefix, name, middleware, domain and where attributes, and accept a closure or a route file.
- `->versions()`, `->sinceVersion()`, `->untilVersion()` and `->controllers()` on individual routes. Constraints are inclusive, compared by the order of the `versions` list, and always narrow when nested.
- One Laravel route per method and URI serves a controller per version (`->controllers()`), selected before Laravel gathers middleware, so controller middleware, constructor and method injection, implicit and explicit binding and authorization run natively. Unmapped versions are not found unless the route explicitly falls back to its own controller.
- Header, query and path resolvers, custom resolvers through the `VersionResolver` contract, an optional default version, and `ApiVersionException` for missing, unknown, conflicting, unavailable and retired versions, with configurable status codes.
- Optional path templates (`path.prefix`, `path.name`) for `Route::version()` groups; no URL prefix is added by default.
- `Request::apiVersion()` and the immutable `Version` (`name()`, `is()`, `atLeast()`, `atMost()`, `after()`, `before()`), kept on the request only.
- `whenVersion()` for JSON resources through the `InteractsWithApiVersion` trait, removing fields with Laravel's `MissingValue` and never calling the closures of removed fields. From Laravel 9 it is also registered as a `JsonResource` macro.
- `VersionedResources`: opt-in mapping of a resource to version-specific resource classes, with the `none`, `base` and `previous` fallbacks.
- `Deprecation` (RFC 9745), `Sunset` (RFC 8594) and `Link` headers per version lifecycle (`active`, `deprecated`, `sunset-announced`, `retired`), and `Vary` on the version header.
- Registration errors for unknown versions, empty constraints, invalid controller maps, duplicate method and URI definitions, duplicate route names and macro name collisions.
- PHPUnit tests, Pint, PHPStan (max), CI, and the Pharaonic repository baseline.

### Compatibility

- PHP 8.0.
- Laravel 6.20 or later.
