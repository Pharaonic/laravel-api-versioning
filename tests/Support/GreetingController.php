<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Tests\Support;

use Illuminate\Http\Request;
use Pharaonic\Laravel\ApiVersioning\ValueObjects\Version;

/**
 * The controller of the complete example in docs/sections/04-basic-usage.md.
 * Kept out of the analysed fixtures: it calls the apiVersion() Request macro
 * as the documentation does, which PHPStan cannot see.
 */
final class GreetingController
{
    /**
     * @return array{version: string, greeting: string}
     */
    public function show(Request $request): array
    {
        $version = $request->apiVersion();
        assert($version instanceof Version);

        return [
            'version' => $version->name(),
            'greeting' => $version->atLeast('v2') ? 'Hello' : 'Hi',
        ];
    }
}
