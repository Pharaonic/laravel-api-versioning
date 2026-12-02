<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Pharaonic\Laravel\ApiVersioning\Concerns\InteractsWithApiVersion;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Models\Widget;

/**
 * Uses the deprecated 6.0 trait name.
 *
 * @property Widget $resource
 */
final class LegacyWidgetResource extends JsonResource
{
    use InteractsWithApiVersion;

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->resource->id,
            'email' => $this->whenVersion('>=v2', fn () => $this->resource->email),
            'tier' => $this->whenVersion('>v2', 'premium', 'basic'),
        ];
    }
}
