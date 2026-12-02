<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Concerns;

/**
 * The 8.0 name of ApiVersionable, kept for existing resources.
 *
 * @deprecated Since 8.2.0. Use Pharaonic\Laravel\ApiVersioning\Concerns\ApiVersionable instead.
 */
trait InteractsWithApiVersion
{
    use ApiVersionable;
}
