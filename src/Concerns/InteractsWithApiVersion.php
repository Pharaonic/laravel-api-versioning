<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Concerns;

/**
 * The 12.0 name of ApiVersionable, kept for existing resources.
 *
 * @deprecated Since 12.2.0. Use Pharaonic\Laravel\ApiVersioning\Concerns\ApiVersionable instead.
 */
trait InteractsWithApiVersion
{
    use ApiVersionable;
}
