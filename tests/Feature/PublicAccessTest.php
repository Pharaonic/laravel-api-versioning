<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Tests\Feature;

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\ApiVersioning\Facades\ApiVersions;
use Pharaonic\Laravel\ApiVersioning\Facades\VersionedResources as VersionedResourcesFacade;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Models\Widget;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\LegacyWidgetResource;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\WidgetResource;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources\WidgetV1Resource;
use Pharaonic\Laravel\ApiVersioning\Tests\TestCase;
use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;
use Pharaonic\Laravel\ApiVersioning\VersionedResources;
use Pharaonic\Laravel\ApiVersioning\VersionRegistry;

/**
 * Dependency injection, the facades and the helpers reach the same services,
 * and the 6.0 names of the trait and of Version keep working.
 */
final class PublicAccessTest extends TestCase
{
    public function test_the_facades_and_helpers_resolve_the_container_singletons(): void
    {
        $registry = $this->app->make(VersionRegistry::class);
        $resources = $this->app->make(VersionedResources::class);

        $this->assertSame($registry, ApiVersions::getFacadeRoot());
        $this->assertSame($registry, api_versions());
        $this->assertSame($resources, VersionedResourcesFacade::getFacadeRoot());
        $this->assertSame($resources, versioned_resources());
    }

    public function test_the_facades_delegate_to_the_services(): void
    {
        $this->assertSame(['v1', 'v2', 'v3'], ApiVersions::all());
        $this->assertTrue(ApiVersions::has('v2'));
        $this->assertSame('v2', ApiVersions::get('v2')->name());
        $this->assertLessThan(0, ApiVersions::compare('v1', 'v3'));
        $this->assertSame(VersionRegistry::ACTIVE, ApiVersions::status('v1'));

        VersionedResourcesFacade::register(WidgetResource::class, ['v1' => WidgetV1Resource::class], VersionedResources::FALLBACK_BASE);

        $this->assertSame(WidgetV1Resource::class, versioned_resources()->resolve(WidgetResource::class, 'v1'));
        $this->assertSame(WidgetResource::class, VersionedResourcesFacade::resolve(WidgetResource::class, 'v2'));
    }

    public function test_the_helpers_follow_a_rebuilt_container_binding(): void
    {
        $first = api_versions();

        $this->versioning(['versions' => ['v1', 'v2']]);
        ApiVersions::clearResolvedInstances();

        $this->assertNotSame($first, api_versions());
        $this->assertSame(api_versions(), ApiVersions::getFacadeRoot());
        $this->assertSame(['v1', 'v2'], ApiVersions::all());
    }

    public function test_the_deprecated_version_class_name_is_the_value_object(): void
    {
        $legacy = 'Pharaonic\Laravel\ApiVersioning\Version';
        $version = api_versions()->get('v2');

        $this->assertTrue(class_exists($legacy));
        $this->assertInstanceOf($legacy, $version);
        $this->assertInstanceOf(Version::class, $version);
        $this->assertSame(Version::class, (new \ReflectionClass($legacy))->getName());
    }

    public function test_the_deprecated_trait_name_behaves_like_the_canonical_trait(): void
    {
        $this->createWidgets();

        Route::middleware(SubstituteBindings::class)->get('legacy/{widget}', function (Widget $widget) {
            return new LegacyWidgetResource($widget);
        })->sinceVersion('v1');

        $v1 = $this->getJson('/legacy/1', ['X-API-Version' => 'v1'])->assertOk()->assertJsonPath('data.tier', 'basic');
        $this->assertArrayNotHasKey('email', $v1->json('data'));

        $this->getJson('/legacy/1', ['X-API-Version' => 'v2'])->assertJsonPath('data.email', 'first@example.com');
        $this->getJson('/legacy/1', ['X-API-Version' => 'v3'])->assertJsonPath('data.tier', 'premium');
    }
}
