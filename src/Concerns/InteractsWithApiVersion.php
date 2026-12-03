<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Concerns;

/**
 * The 11.0 name of ApiVersionable, kept for existing resources.
 *
 * @deprecated Since 11.2.0. Use Pharaonic\Laravel\ApiVersioning\Concerns\ApiVersionable instead.
 */
trait InteractsWithApiVersion
{
    use ApiVersionable;
}
