<?php

declare(strict_types=1);

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\ApiVersioning\Facades\ApiVersions;
use Pharaonic\Laravel\ApiVersioning\Facades\VersionedResources as VersionedResourcesFacade;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Models\Widget;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\LegacyWidgetResource;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\WidgetResource;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\WidgetV1Resource;
use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;
use Pharaonic\Laravel\ApiVersioning\VersionedResources;
use Pharaonic\Laravel\ApiVersioning\VersionRegistry;

// Dependency injection, the facades and the helpers reach the same services,
// and the 12.0 names of the trait and of Version keep working.

test('the facades and helpers resolve the container singletons', function () {
    $registry = $this->app->make(VersionRegistry::class);
    $resources = $this->app->make(VersionedResources::class);

    expect(ApiVersions::getFacadeRoot())->toBe($registry)
        ->and(api_versions())->toBe($registry)
        ->and(VersionedResourcesFacade::getFacadeRoot())->toBe($resources)
        ->and(versioned_resources())->toBe($resources);
});

test('the facades delegate to the services', function () {
    expect(ApiVersions::all())->toBe(['v1', 'v2', 'v3'])
        ->and(ApiVersions::has('v2'))->toBeTrue()
        ->and(ApiVersions::get('v2')->name())->toBe('v2')
        ->and(ApiVersions::compare('v1', 'v3'))->toBeLessThan(0)
        ->and(ApiVersions::status('v1'))->toBe(VersionRegistry::ACTIVE);

    VersionedResourcesFacade::register(WidgetResource::class, ['v1' => WidgetV1Resource::class], VersionedResources::FALLBACK_BASE);

    expect(versioned_resources()->resolve(WidgetResource::class, 'v1'))->toBe(WidgetV1Resource::class)
        ->and(VersionedResourcesFacade::resolve(WidgetResource::class, 'v2'))->toBe(WidgetResource::class);
});

test('the helpers follow a rebuilt container binding', function () {
    $first = api_versions();

    $this->versioning(['versions' => ['v1', 'v2']]);
    ApiVersions::clearResolvedInstances();

    expect(api_versions())->not->toBe($first)
        ->and(ApiVersions::getFacadeRoot())->toBe(api_versions())
        ->and(ApiVersions::all())->toBe(['v1', 'v2']);
});

test('the deprecated version class name is the value object', function () {
    $legacy = 'Pharaonic\Laravel\ApiVersioning\Version';
    $version = api_versions()->get('v2');

    expect(class_exists($legacy))->toBeTrue()
        ->and($version)->toBeInstanceOf($legacy)
        ->and($version)->toBeInstanceOf(Version::class)
        ->and((new ReflectionClass($legacy))->getName())->toBe(Version::class);
});

test('the deprecated trait name behaves like the canonical trait', function () {
    $this->createWidgets();

    Route::middleware(SubstituteBindings::class)->get('legacy/{widget}', function (Widget $widget) {
        return new LegacyWidgetResource($widget);
    })->sinceVersion('v1');

    $v1 = $this->getJson('/legacy/1', ['X-API-Version' => 'v1'])->assertOk()->assertJsonPath('data.tier', 'basic');
    expect($v1->json('data'))->not->toHaveKey('email');

    $this->getJson('/legacy/1', ['X-API-Version' => 'v2'])->assertJsonPath('data.email', 'first@example.com');
    $this->getJson('/legacy/1', ['X-API-Version' => 'v3'])->assertJsonPath('data.tier', 'premium');
});
