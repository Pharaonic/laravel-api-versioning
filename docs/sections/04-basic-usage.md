## Basic Usage

A route becomes versioned when it gets a version constraint, either from a group or on the route itself. Versioned routes resolve the request's version before anything else runs; other routes are untouched.

### A Complete Example

One endpoint that exists in every version and answers differently from `v2`:

- ===Configuration

  ```php title="config/pharaonic/api-versioning.php"
  return [
      'versions' => ['v1', 'v2', 'v3'],
      'resolvers' => ['path', 'header'],
  ];
  ```

- ===Routes

  ```php title="routes/api.php"
  use App\Http\Controllers\GreetingController;
  use Illuminate\Support\Facades\Route;

  Route::get('greeting', [GreetingController::class, 'show'])->sinceVersion('v1');
  ```

- ===Controller

  ```php title="app/Http/Controllers/GreetingController.php"
  <?php

  namespace App\Http\Controllers;

  use Illuminate\Http\Request;

  class GreetingController extends Controller
  {
      public function show(Request $request)
      {
          $version = $request->apiVersion();

          return [
              'version' => $version->name(),
              'greeting' => $version->atLeast('v2') ? 'Hello' : 'Hi',
          ];
      }
  }
  ```

Keys you leave out keep their defaults, so this file works as it is; the file published in [Installation](#installation) holds every key. Then call the endpoint:

```bash title="Terminal" no-line-numbers
curl https://example.com/api/greeting -H "Accept: application/json" -H "X-API-Version: v1"
# {"version":"v1","greeting":"Hi"}

curl https://example.com/api/greeting -H "Accept: application/json" -H "X-API-Version: v2"
# {"version":"v2","greeting":"Hello"}

curl -i https://example.com/api/greeting -H "Accept: application/json"
# HTTP/1.1 400 Bad Request
# {"message":"An API version is required."}
```

The rest of this page and the next ones build on this: constraints decide where a route exists, controllers and resources decide what it returns.

### Constraints

```php title="routes/api.php"
use App\Http\Controllers\LegacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;

Route::get('profile', [ProfileController::class, 'show'])->sinceVersion('v1');
Route::get('reports', [ReportController::class, 'index'])->sinceVersion('v2');
Route::get('legacy', [LegacyController::class, 'index'])->untilVersion('v2');
```

With `X-API-Version: v1`, `/reports` is not found and `/legacy` works; with `v3`, `/reports` works and `/legacy` is not found.

### Reading the Version

`Request::apiVersion()` returns the resolved `Version`, or `null` on a route that is not versioned:

```php title="app/Http/Controllers/ProfileController.php"
public function show(Request $request)
{
    $version = $request->apiVersion();

    $version->name();          // "v2"
    $version->is('v2');        // true
    $version->atLeast('v2');   // true
    $version->before('v3');    // true
}
```

### Resolution Order

For every versioned route the package:

1. asks every enabled resolver for a version and rejects unknown values;
2. rejects the request when two resolvers name different versions;
3. uses the configured `default` when no resolver found one, or rejects the request;
4. rejects retired versions, then versions the route is not available in;
5. selects the version's controller, when the route maps controllers.

:::tip Shared routes are the norm
Most endpoints exist in every version. Give them `->sinceVersion('v1')` (or wrap them in `Route::sinceVersion('v1')->group(...)`), and change them per version with `whenVersion()` in resources or with `->controllers()`.
:::
