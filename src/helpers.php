<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Pharaonic\Laravel\ApiVersioning\VersionedResources;
use Pharaonic\Laravel\ApiVersioning\VersionRegistry;

if (! function_exists('api_versions')) {
    /**
     * The VersionRegistry singleton, the same instance as the ApiVersions facade and dependency injection.
     */
    function api_versions(): VersionRegistry
    {
        /** @var VersionRegistry */
        return Container::getInstance()->make(VersionRegistry::class);
    }
}

if (! function_exists('versioned_resources')) {
    /**
     * The VersionedResources singleton, the same instance as the VersionedResources facade and dependency injection.
     */
    function versioned_resources(): VersionedResources
    {
        /** @var VersionedResources */
        return Container::getInstance()->make(VersionedResources::class);
    }
}
