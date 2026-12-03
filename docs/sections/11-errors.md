## Errors

Rejected requests throw `Pharaonic\Laravel\ApiVersioning\Exceptions\ApiVersionException`, an `HttpException` that Laravel renders like any other. Messages never repeat what the client sent.

| `errorCode()` | Default status | When |
| --- | --- | --- |
| `ApiVersionException::MISSING` (`MISSING_API_VERSION`) | 400 | no version and no `default` |
| `ApiVersionException::UNKNOWN` (`UNKNOWN_API_VERSION`) | 400 | a version that is not declared |
| `ApiVersionException::CONFLICT` (`VERSION_CONFLICT`) | 400 | two sources name different versions |
| `ApiVersionException::UNAVAILABLE` (`API_VERSION_UNAVAILABLE`) | 404 | the endpoint does not exist in the version |
| `ApiVersionException::RETIRED` (`API_VERSION_RETIRED`) | 410 | the version is retired |

Change the statuses with `status.*`. When the header resolver is enabled, these errors carry `Vary` too.

### Example Responses

With `versions` set to `['v1', 'v2']` and the default `header` resolver, Laravel renders a rejected JSON request like any HTTP exception:

```bash title="Terminal" no-line-numbers
curl -i https://example.com/api/profile -H "Accept: application/json" -H "X-API-Version: v9"
```

```text title="Response" no-copy
HTTP/1.1 400 Bad Request
Content-Type: application/json
Vary: X-API-Version

{"message": "Unknown API version."}
```

| Request | Status | `message` |
| --- | --- | --- |
| no version, no `default` | 400 | `An API version is required.` |
| `X-API-Version: v9` | 400 | `Unknown API version.` |
| `X-API-Version: v1` and `?version=v2` (with the `query` resolver enabled) | 400 | `The request names conflicting API versions.` |
| `X-API-Version: v1` on a `->sinceVersion('v2')` route | 404 | `Not Found.` |
| a `retired` version | 410 | `This API version has been retired.` |

The message follows the application locale (see below); the version the client sent is never repeated.

### Your Own Error Format

To use your own error format, render the exception where the application configures exceptions:

```php title="bootstrap/app.php"
use Illuminate\Foundation\Configuration\Exceptions;
use Pharaonic\Laravel\ApiVersioning\Exceptions\ApiVersionException;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(function (ApiVersionException $e) {
        return response()->json(['error' => $e->errorCode(), 'message' => $e->localizedMessage()], $e->getStatusCode(), $e->getHeaders());
    });
})
```

### Translated Messages

The messages are translated in the application locale from `api-versioning::messages` (`missing`, `unknown`, `conflict`, `unavailable`, `retired`). English and Arabic ship with the package, and a locale without a line falls back to English. From 13.2.0, Laravel's own rendering uses the translated message: with the `ar` locale the 400 above reads `{"message": "إصدار الـ API غير معروف."}`, and with `en` the response is exactly the English one. `localizedMessage()` returns the same message for your own error format, as in the handler above; `getMessage()`, which your logs record, stays in English. With `pharaonic/laravel-api-response` the envelope uses the translated message by itself. Error codes never change with the locale.

Publish the files to change a line or add a language:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=api-versioning-translations
```

Version errors are found right after the route is matched, before the route's middleware: a request with an unknown version gets 400 even when the route needs authentication.

### Registration Errors

Mistakes in route definitions fail when the routes are registered, with the route in the message: unknown or duplicate versions, constraints that leave no version, invalid controller maps, nested `Route::version()` groups, duplicate method and URI definitions, and duplicate route names in version groups. They are `InvalidArgumentException` or `LogicException`, and they also stop `route:cache` and other Artisan commands, which load the routes.
