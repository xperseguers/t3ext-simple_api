# Simple API for TYPO3

Service to route HTTP/REST requests to your own controllers.

**BEWARE:** This extension is expected to be used by TYPO3 developers and acts as a central hub to route requests to
your own business logic.


## Features

- Support for authenticated method calls
- Support for localized calls (taking the language into account)
- Support for cached calls and transparent access to the TYPO3 caching framework within your API handler
- Support for dynamically generating a documentation of your API
- Automatic flushing of cache entries when editing records in Backend (use `<table-name>%<uid>` in the list of corresponding tags)

Compatible with TYPO3 v11, v12 and v13.

API handlers are instantiated with `GeneralUtility::makeInstance()`. To use constructor dependency injection, register
your handler as a public service in your extension.


## Registration of handlers

First of all you should add a dependency to your `composer.json` (and `ext_emconf.php`), either as a requirement or as a
suggestion, depending on what you prefer:

```
composer require causal/simple_api
```

Then, within `ext_localconf.php`:

```
$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['simple_api']['apiHandlers'][] = [
    'route' => '/some-route',
    'class' => \VENDOR\YourExt\Api\YourClass::class,
];
```

you may register a pattern instead of a fixed route:

```
$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['simple_api']['apiPatternHandlers'][] = [
    'route' => '/members/\d+/history',
    'class' => \VENDOR\YourExt\Api\YourClass::class,
];
```

Your handler must extend `\Causal\SimpleApi\Controller\AbstractHandler`.


### Handler Keys

The registration array supports various keys:

- **route** [*mandatory*]: The route to register.

- **class** [*mandatory*]: The class handling requests to the corresponding route.

- **contentType** [*optional*]: Content type of the payload accepted by a POST or PUT request. A payload of type
  `application/json` is decoded and merged into the parameters before invoking your handler. With any other content
  type, your handler has to read the payload from `php://input`.

- **methods** [*optional*]: The comma-separated list of HTTP methods accepted by the handler (e.g., "POST"). Defaults to
  `GET`.

- **restricted** [*optional*]: Whether the API call expects an authenticated call (using `HTTP_X_AUTHORIZATION` header).
  If restricting access to part of your API, you **must** register a route with name `/authenticate` which will get the
  `HTTP_X_AUTHORIZATION` header, do something with it and return an array with following keys:

  - `success => true` (or `false`). Will be passed as `_authenticated` boolean flag to the API handler
  - Custom keys will be prefixed by `_` and passed as-is to the API handler (e.g., `user` will become `_user`)
  - Custom boolean flag `demo` may be used to specify that the authentication succeeded but with "demonstration"
    capabilities. This needs to be then handled in your API controller by checking, as expected, boolean flag parameter
    `_demo`.

  **Hint:** If `HTTP_X_AUTHORIZATION` header is present, the authentication will take place and your handler will be
  invoked regardless of the outcome of the call, if you did not explicitly marked your handler as "restricted".

- **deprecated** [*optional*]: Boolean flag to mark the corresponding route as deprecated in the documentation.


### Parameters

Parameters whose name starts with an underscore (e.g., `_authenticated`) are reserved for internal use. Any such
parameter sent by the client, in the query string or in the body, is removed before invoking your API handler.


### Payload

Following rules apply with the payload you return from your API handler:

- Payload is expected to be an array and will be returned as content-type `application/json`. If you want to return
  another content-type (such as an image), you should do it in your own API handler and `exit()` afterwards.
- Responses to anonymous requests may be cached by the client for one day (`Cache-Control: max-age=86400`), responses
  to authenticated requests may not.
- If your handler returns `null` or if no handler is found, a HTTP 404 error is returned.
- Following exceptions from namespace `\Causal\SimpleApi\Exception` may be thrown:

  | Exception                  | HTTP status | Response |
  |----------------------------|-------------|----------|
  | `JsonMessageException`     | 400         | JSON     |
  | `ForbiddenException`       | 403         | XML      |
  | `MethodNotAllowedException`| 405         | XML      |
  | `UpgradeRequiredException` | 426         | XML      |

- Any other exception results in a HTTP 500 error. Its message is logged but only returned to the client in the
  `Development` application context. Use `JsonMessageException` to send an error message to the client.


## Known Issues and Workaround

The following only applies to TYPO3 v11; method `includeTCA()` does nothing as of TYPO3 v12.

- Extbase repositories may be used within your API handlers but you need to manually invoke method `includeTCA()` from
  the base class in order for the Extbase mapping to be available to returned objects. This call should typically be
  part of the `initialize()` method you can override in your handler and which is called before invoking `handle()`.

  **BEWARE:** If you don't properly include the TCA of your domain model, you may corrupt the Extbase datamap cache by
  storing incomplete mapping definition into the cache backend for `extbase_datamapfactory_datamap` (e.g., table
  `cf_extbase_datamapfactory_datamap` with out-of-the-box TYPO3 settings). In such case, you will need to flush that
  cache manually.


## Installation

1. Install the extension:

   ```
   composer require causal/simple_api
   ```

2. Create a site configuration dedicated to your API, e.g., `config/sites/api/config.yaml`, whose `base` is the URL
   prefix of your API (e.g., `https://www.example.com/api/`).

3. In the extension configuration, set `siteIdentifier` to the identifier of that site (`api` in this example).

Every request whose URL starts with the base of this site is then handled by this extension, no rewrite rule is needed.
Calling the base URL itself shows the documentation of your API.

Optional settings of the extension configuration:

- `apiTitle`: title of the documentation pages
- `cors.allowOrigins`: comma-separated list of origins allowed for Cross-Origin Resource Sharing, or `*`
- `documentationRedirect`: URL to redirect to instead of showing the built-in documentation


## Localization

Add the query parameter `locale` to your request (e.g., `?locale=fr`) to use the corresponding language of the site.
The default language of the site is used otherwise.
