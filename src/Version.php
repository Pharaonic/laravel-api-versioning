<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning;

use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;

/*
 * Pharaonic\Laravel\ApiVersioning\Version is the 12.0 name of
 * Pharaonic\Laravel\ApiVersioning\ValueObjects\Version. It is the same class
 * under another name, so type declarations, instanceof checks and existing
 * imports keep working on every 12.x release.
 *
 * @deprecated Since 12.2.0. Import Pharaonic\Laravel\ApiVersioning\ValueObjects\Version instead.
 */
if (! class_exists('Pharaonic\Laravel\ApiVersioning\Version', false)) {
    class_alias(Version::class, 'Pharaonic\Laravel\ApiVersioning\Version');
}
