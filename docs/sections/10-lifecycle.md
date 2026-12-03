## Lifecycle Headers

Each version has a lifecycle status:

```php title="config/pharaonic/api-versioning.php"
'lifecycle' => [
    'v1' => ['status' => 'retired', 'sunset_at' => '2026-01-01'],
    'v2' => [
        'status' => 'deprecated',
        'deprecated_at' => '2026-06-01',
        'sunset_at' => '2027-01-01',
        'link' => 'https://example.com/docs/migrating-to-v3',
    ],
    'v3' => ['status' => 'sunset-announced', 'sunset_at' => '2028-01-01'],
],
```

| Status | Responses |
| --- | --- |
| `active` (default) | no lifecycle headers |
| `deprecated` | `Deprecation: @1780272000` (RFC 9745, needs `deprecated_at`), `Sunset: Fri, 01 Jan 2027 00:00:00 GMT` when `sunset_at` is set, `Link: <…>; rel="deprecation"` when `link` is set |
| `sunset-announced` | `Sunset: Sat, 01 Jan 2028 00:00:00 GMT` (RFC 8594, needs `sunset_at`), `Deprecation` when `deprecated_at` is set, `Link: <…>; rel="sunset"` |
| `retired` | the request is rejected with `status.retired` (410 by default) and the `Sunset` header when set |

Dates are read in UTC. A sunset date is only announced: a version stops being served when you set its status to `retired`, never automatically. Headers your application already sets are kept, `Link` values are added next to yours, and response bodies are never changed.

### Example Response

With the configuration above, a `v2` request is served and announces its deprecation:

```bash title="Terminal" no-line-numbers
curl -i https://example.com/api/users -H "X-API-Version: v2"
```

```text title="Response" no-copy
HTTP/1.1 200 OK
Content-Type: application/json
Vary: X-API-Version
Deprecation: @1780272000
Sunset: Fri, 01 Jan 2027 00:00:00 GMT
Link: <https://example.com/docs/migrating-to-v3>; rel="deprecation"
```

A `v1` request is rejected, with its sunset date:

```text title="Response" no-copy
HTTP/1.1 410 Gone
Content-Type: application/json
Vary: X-API-Version
Sunset: Thu, 01 Jan 2026 00:00:00 GMT

{"message": "This API version has been retired."}
```
