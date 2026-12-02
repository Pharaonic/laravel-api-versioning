<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Facades;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Facade;
use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;

/**
 * The VersionedResources singleton: the opt-in map of resource classes per version.
 *
 * @method static void register(string $resource, array<string, class-string<JsonResource>> $versions, string|null $fallback = null)
 * @method static class-string<JsonResource> resolve(string $resource, Version|string|null $version = null)
 * @method static JsonResource make(string $resource, mixed $value)
 * @method static AnonymousResourceCollection collection(string $resource, mixed $value)
 *
 * @see \Pharaonic\Laravel\ApiVersioning\VersionedResources
 */
final class VersionedResources extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Pharaonic\Laravel\ApiVersioning\VersionedResources::class;
    }
}
