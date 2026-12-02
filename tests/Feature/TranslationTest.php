<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\Exceptions\Handler;
use Pharaonic\Laravel\ApiVersioning\ApiVersioningServiceProvider;
use Pharaonic\Laravel\ApiVersioning\Exceptions\ApiVersionException;
use Pharaonic\Laravel\ApiVersioning\Tests\Fixtures\Controllers\ProfileController;

beforeEach(function () {
    Route::get('profile', ProfileController::class)->sinceVersion('v1');
});

test('the message of each error follows the current locale', function (string $code, string $message) {
    $this->app->setLocale('ar');

    expect((new ApiVersionException(400, $code))->localizedMessage())->toBe($message);
})->with([
    [ApiVersionException::MISSING, 'يجب تحديد إصدار الـ API.'],
    [ApiVersionException::UNKNOWN, 'إصدار الـ API غير معروف.'],
    [ApiVersionException::CONFLICT, 'الطلب يحدد إصدارات API متعارضة.'],
    [ApiVersionException::UNAVAILABLE, 'غير موجود.'],
    [ApiVersionException::RETIRED, 'تم إيقاف هذا الإصدار من الـ API.'],
]);

test('the english lines are the messages of the exception', function (string $code) {
    $exception = new ApiVersionException(400, $code);

    expect($exception->localizedMessage())->toBe($exception->getMessage());
})->with([ApiVersionException::MISSING, ApiVersionException::UNKNOWN, ApiVersionException::CONFLICT, ApiVersionException::UNAVAILABLE, ApiVersionException::RETIRED, 'OTHER']);

test('laravel renders the english message unchanged in english', function () {
    $this->app->setLocale('en');

    $response = $this->getJson('/profile')->assertStatus(400);

    expect($response->json())->toBe(['message' => 'An API version is required.'])
        ->and($response->headers->get('Vary'))->toBe('X-API-Version');
});

test('laravel renders the message in the current locale', function () {
    $this->app->setLocale('ar');

    $response = $this->getJson('/profile')->assertStatus(400);

    expect($response->json())->toBe(['message' => 'يجب تحديد إصدار الـ API.'])
        ->and($response->headers->get('Vary'))->toBe('X-API-Version');

    $this->getJson('/profile', ['X-API-Version' => 'v9'])->assertStatus(400)->assertExactJson(['message' => 'إصدار الـ API غير معروف.']);
});

test('the localized rendering keeps the status, the headers and the english message for logs', function () {
    $this->app->setLocale('ar');
    $this->versioning(['lifecycle' => ['v1' => ['status' => 'retired', 'sunset_at' => '2026-01-01']]]);

    $exception = null;

    try {
        $this->withoutExceptionHandling()->getJson('/profile', ['X-API-Version' => 'v1']);
    } catch (ApiVersionException $e) {
        $exception = $e;
    }

    expect($exception)->toBeInstanceOf(ApiVersionException::class)
        ->and($exception?->getMessage())->toBe('This API version has been retired.');

    $this->withExceptionHandling()->getJson('/profile', ['X-API-Version' => 'v1'])
        ->assertStatus(410)
        ->assertHeader('Sunset', 'Thu, 01 Jan 2026 00:00:00 GMT')
        ->assertExactJson(['message' => 'تم إيقاف هذا الإصدار من الـ API.']);
});

test('an html request keeps laravel html rendering', function () {
    $this->app->setLocale('en');
    $english = $this->get('/profile', ['Accept' => 'text/html'])->assertStatus(400);

    $this->app->setLocale('ar');
    $arabic = $this->get('/profile', ['Accept' => 'text/html'])->assertStatus(400);

    expect($arabic->getContent())->toBe($english->getContent())
        ->and($arabic->headers->get('Vary'))->toBe('X-API-Version');
});

test('an application override of an english line is rendered', function () {
    $this->app->setLocale('en');
    $this->app['translator']->addLines(['messages.missing' => 'Send an X-API-Version header.'], 'en', 'api-versioning');

    $this->getJson('/profile')->assertStatus(400)->assertExactJson(['message' => 'Send an X-API-Version header.']);
});

test('the application handler still renders its own format', function () {
    $this->app->setLocale('ar');

    $this->app->singleton(ExceptionHandler::class, function ($app) {
        return new class($app) extends Handler
        {
            public function render($request, Throwable $e)
            {
                if ($e instanceof ApiVersionException) {
                    return response()->json(['error' => $e->errorCode(), 'message' => $e->getMessage()], $e->getStatusCode());
                }

                return parent::render($request, $e);
            }
        };
    });

    $this->getJson('/profile')->assertStatus(400)->assertExactJson(['error' => ApiVersionException::MISSING, 'message' => 'An API version is required.']);
});

test('unknown locales fall back to english and the application can override a line', function () {
    $this->app->setLocale('xx');

    expect((new ApiVersionException(400, ApiVersionException::UNKNOWN))->localizedMessage())->toBe('Unknown API version.');

    $this->app->setLocale('en');
    $this->app['translator']->addLines(['messages.unknown' => 'No such version.'], 'en', 'api-versioning');

    expect((new ApiVersionException(400, ApiVersionException::UNKNOWN))->localizedMessage())->toBe('No such version.');
});

test('the translations are published with the four tags', function (string $tag) {
    expect(ServiceProvider::pathsToPublish(ApiVersioningServiceProvider::class, $tag))->toContain($this->app->resourcePath('lang/vendor/api-versioning'));
})->with(['pharaonic', 'laravel-api-versioning', 'pharaonic-translations', 'api-versioning-translations']);

test('every locale has the english keys', function () {
    $english = require __DIR__.'/../../resources/lang/en/messages.php';

    foreach (glob(__DIR__.'/../../resources/lang/*/messages.php') ?: [] as $file) {
        expect(array_keys(require $file))->toBe(array_keys($english));
    }
});
