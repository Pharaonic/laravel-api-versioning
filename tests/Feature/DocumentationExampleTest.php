<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\ApiVersioning\Tests\Support\GreetingController;
use Pharaonic\Laravel\ApiVersioning\Tests\TestCase;

/**
 * The complete example of the Basic Usage page and the responses it documents.
 */
final class DocumentationExampleTest extends TestCase
{
    public function test_the_basic_usage_example_answers_as_documented(): void
    {
        $this->versioning(['versions' => ['v1', 'v2', 'v3'], 'resolvers' => ['path', 'header']]);

        Route::prefix('api')->group(function (): void {
            Route::get('greeting', GreetingController::class.'@show')->sinceVersion('v1');
        });

        $this->getJson('/api/greeting', ['X-API-Version' => 'v1'])->assertOk()->assertExactJson(['version' => 'v1', 'greeting' => 'Hi']);
        $this->getJson('/api/greeting', ['X-API-Version' => 'v2'])->assertOk()->assertExactJson(['version' => 'v2', 'greeting' => 'Hello']);
        $this->getJson('/api/greeting')->assertStatus(400)->assertExactJson(['message' => 'An API version is required.']);
    }

    public function test_the_error_examples_answer_as_documented(): void
    {
        $this->versioning(['versions' => ['v1', 'v2'], 'resolvers' => ['header', 'query']]);

        Route::prefix('api')->group(function (): void {
            Route::get('profile', GreetingController::class.'@show')->sinceVersion('v1');
            Route::get('reports', GreetingController::class.'@show')->sinceVersion('v2');
        });

        $unknown = $this->getJson('/api/profile', ['X-API-Version' => 'v9'])->assertStatus(400)->assertExactJson(['message' => 'Unknown API version.']);
        $this->assertSame('X-API-Version', $unknown->headers->get('Vary'));

        $this->getJson('/api/profile?version=v2', ['X-API-Version' => 'v1'])->assertStatus(400)->assertExactJson(['message' => 'The request names conflicting API versions.']);
        $this->getJson('/api/reports', ['X-API-Version' => 'v1'])->assertStatus(404)->assertExactJson(['message' => 'Not Found.']);
    }

    public function test_the_lifecycle_example_answers_as_documented(): void
    {
        $this->versioning(['versions' => ['v1', 'v2', 'v3'], 'lifecycle' => [
            'v1' => ['status' => 'retired', 'sunset_at' => '2026-01-01'],
            'v2' => ['status' => 'deprecated', 'deprecated_at' => '2026-06-01', 'sunset_at' => '2027-01-01', 'link' => 'https://example.com/docs/migrating-to-v3'],
            'v3' => ['status' => 'sunset-announced', 'sunset_at' => '2028-01-01'],
        ]]);

        Route::get('api/users', GreetingController::class.'@show')->sinceVersion('v1');

        $this->getJson('/api/users', ['X-API-Version' => 'v2'])->assertOk()
            ->assertHeader('Deprecation', '@1780272000')
            ->assertHeader('Sunset', 'Fri, 01 Jan 2027 00:00:00 GMT')
            ->assertHeader('Link', '<https://example.com/docs/migrating-to-v3>; rel="deprecation"');

        $this->getJson('/api/users', ['X-API-Version' => 'v3'])->assertOk()->assertHeader('Sunset', 'Sat, 01 Jan 2028 00:00:00 GMT');

        $this->getJson('/api/users', ['X-API-Version' => 'v1'])->assertStatus(410)
            ->assertHeader('Sunset', 'Thu, 01 Jan 2026 00:00:00 GMT')
            ->assertExactJson(['message' => 'This API version has been retired.']);
    }
}
