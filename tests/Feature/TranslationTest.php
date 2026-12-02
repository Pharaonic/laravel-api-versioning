<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiVersioning\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\ApiVersioning\ApiVersioningServiceProvider;
use Pharaonic\Laravel\ApiVersioning\Exceptions\ApiVersionException;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Controllers\ProfileController;
use Pharaonic\Laravel\ApiVersioning\Tests\TestCase;

final class TranslationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('profile', ProfileController::class)->sinceVersion('v1');
    }

    public function test_the_message_of_each_error_follows_the_current_locale(): void
    {
        $this->app->setLocale('ar');

        $cases = [
            ApiVersionException::MISSING => 'يجب تحديد إصدار الـ API.',
            ApiVersionException::UNKNOWN => 'إصدار الـ API غير معروف.',
            ApiVersionException::CONFLICT => 'الطلب يحدد إصدارات API متعارضة.',
            ApiVersionException::UNAVAILABLE => 'غير موجود.',
            ApiVersionException::RETIRED => 'تم إيقاف هذا الإصدار من الـ API.',
        ];

        foreach ($cases as $code => $message) {
            $this->assertSame($message, (new ApiVersionException(400, $code))->localizedMessage(), $code);
        }
    }

    public function test_the_english_lines_are_the_messages_of_the_exception(): void
    {
        foreach ([ApiVersionException::MISSING, ApiVersionException::UNKNOWN, ApiVersionException::CONFLICT, ApiVersionException::UNAVAILABLE, ApiVersionException::RETIRED, 'OTHER'] as $code) {
            $exception = new ApiVersionException(400, $code);

            $this->assertSame($exception->getMessage(), $exception->localizedMessage(), $code);
        }
    }

    public function test_laravel_renders_the_english_message_unchanged_in_english(): void
    {
        $this->app->setLocale('en');

        $response = $this->getJson('/profile')->assertStatus(400);

        $this->assertSame(['message' => 'An API version is required.'], $response->json());
        $this->assertSame('X-API-Version', $response->headers->get('Vary'));
    }

    public function test_laravel_renders_the_message_in_the_current_locale(): void
    {
        $this->app->setLocale('ar');

        $response = $this->getJson('/profile')->assertStatus(400);

        $this->assertSame(['message' => 'يجب تحديد إصدار الـ API.'], $response->json());
        $this->assertSame('X-API-Version', $response->headers->get('Vary'));

        $this->getJson('/profile', ['X-API-Version' => 'v9'])->assertStatus(400)->assertExactJson(['message' => 'إصدار الـ API غير معروف.']);
    }

    public function test_the_localized_rendering_keeps_the_status_headers_and_the_english_message_for_logs(): void
    {
        $this->app->setLocale('ar');
        $this->versioning(['lifecycle' => ['v1' => ['status' => 'retired', 'sunset_at' => '2026-01-01']]]);

        $exception = null;

        try {
            $this->withoutExceptionHandling()->getJson('/profile', ['X-API-Version' => 'v1']);
        } catch (ApiVersionException $e) {
            $exception = $e;
        }

        $this->assertInstanceOf(ApiVersionException::class, $exception);
        $this->assertSame('This API version has been retired.', $exception->getMessage());

        $this->withExceptionHandling()->getJson('/profile', ['X-API-Version' => 'v1'])
            ->assertStatus(410)
            ->assertHeader('Sunset', 'Thu, 01 Jan 2026 00:00:00 GMT')
            ->assertExactJson(['message' => 'تم إيقاف هذا الإصدار من الـ API.']);
    }

    public function test_an_html_request_keeps_laravel_html_rendering(): void
    {
        $this->app->setLocale('en');
        $english = $this->get('/profile', ['Accept' => 'text/html'])->assertStatus(400);

        $this->app->setLocale('ar');
        $arabic = $this->get('/profile', ['Accept' => 'text/html'])->assertStatus(400);

        $this->assertSame($english->getContent(), $arabic->getContent());
        $this->assertSame('X-API-Version', $arabic->headers->get('Vary'));
    }

    public function test_an_application_override_of_an_english_line_is_rendered(): void
    {
        $this->app->setLocale('en');
        $this->app['translator']->addLines(['messages.missing' => 'Send an X-API-Version header.'], 'en', 'api-versioning');

        $this->getJson('/profile')->assertStatus(400)->assertExactJson(['message' => 'Send an X-API-Version header.']);
    }

    public function test_the_application_handler_still_renders_its_own_format(): void
    {
        $this->app->setLocale('ar');

        $this->app->singleton(\Illuminate\Contracts\Debug\ExceptionHandler::class, function ($app) {
            return new class($app) extends \Orchestra\Testbench\Exceptions\Handler
            {
                public function render($request, \Exception $e)
                {
                    if ($e instanceof ApiVersionException) {
                        return response()->json(['error' => $e->errorCode(), 'message' => $e->getMessage()], $e->getStatusCode());
                    }

                    return parent::render($request, $e);
                }
            };
        });

        $this->getJson('/profile')->assertStatus(400)->assertExactJson(['error' => ApiVersionException::MISSING, 'message' => 'An API version is required.']);
    }

    public function test_unknown_locales_fall_back_to_english_and_the_application_can_override_a_line(): void
    {
        $this->app->setLocale('xx');

        $this->assertSame('Unknown API version.', (new ApiVersionException(400, ApiVersionException::UNKNOWN))->localizedMessage());

        $this->app->setLocale('en');
        $this->app['translator']->addLines(['messages.unknown' => 'No such version.'], 'en', 'api-versioning');

        $this->assertSame('No such version.', (new ApiVersionException(400, ApiVersionException::UNKNOWN))->localizedMessage());
    }

    public function test_the_translations_are_published_with_the_four_tags(): void
    {
        foreach (['pharaonic', 'laravel-api-versioning', 'pharaonic-translations', 'api-versioning-translations'] as $tag) {
            $this->assertContains($this->app->resourcePath('lang/vendor/api-versioning'), ServiceProvider::pathsToPublish(ApiVersioningServiceProvider::class, $tag), $tag);
        }
    }

    public function test_every_locale_has_the_english_keys(): void
    {
        $english = require __DIR__.'/../../resources/lang/en/messages.php';

        foreach (glob(__DIR__.'/../../resources/lang/*/messages.php') ?: [] as $file) {
            $this->assertSame(array_keys($english), array_keys(require $file), $file);
        }
    }
}
