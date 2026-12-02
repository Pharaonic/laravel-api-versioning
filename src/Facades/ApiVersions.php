<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Facades;

use Illuminate\Support\Facades\Facade;
use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;
use Pharaonic\Laravel\ApiVersioning\VersionRegistry;

/**
 * The VersionRegistry singleton: the declared versions, their order, the
 * default version and each version's lifecycle status.
 *
 * @method static list<string> all()
 * @method static bool has(string $name)
 * @method static Version get(string $name)
 * @method static Version|null default()
 * @method static int compare(Version|string $a, Version|string $b)
 * @method static string status(Version|string $version)
 *
 * @see VersionRegistry
 */
final class ApiVersions extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return VersionRegistry::class;
    }
}
