# Inertia v3 — Forms and HTTP: Form, useForm, uploads, validation, useHttp, CSRF, events, errors, progress

Catalogued from https://inertiajs.com/docs/v3; the project comparison at the end names this project's files.

## Scope and method


This report covers the eight official Inertia v3 pages in part 3, with Vue and Laravel examples and a project comparison. Defaults are stated where the documentation gives them; the pages do not specify a default for every option. Version changes are attributed to the v3 upgrade guide or explicitly identified as comparisons.

## Forms


[Forms, v3](https://inertiajs.com/docs/v3/the-basics/forms) explains visit-based forms, server redirects, validation, uploads, optimistic updates and standalone requests. Both `<Form>` and `useForm` submit without a full reload; the latter gives programmatic control. Laravel generally validates, saves, and redirects; it does not require a JSON response. Equivalent abbreviated examples from the page:

```vue
<Form action="/users" method="post" #default="{ errors, processing }">
  <input name="name" />
  <div v-if="errors.name">{{ errors.name }}</div>
  <button :disabled="processing">Create</button>
</Form>
```

```php
public function store(Request $request) {
    User::create($request->validate(['name' => ['required', 'max:50']]));
    return to_route('users.index');
}
```

`<Form>` submits named native inputs; it handles nested bracket and dotted names, arrays and files. `action` takes a URL or Wayfinder action object (method and URL inferred), `method` is the HTTP method; `transform(data)` returns changed submission data. Default values come from inputs, selection and checked state. Checkbox without a value sends `on`, which may fail boolean validation: give an explicit value. Escape a literal dot with a backslash; errors for nested names use dotted keys.

Submission props shown: `error-bag`, `query-string-array-format`, `headers`, `show-progress`, `transform`, `optimistic(props, data)`, `invalidate-cache-tags`, `disable-while-processing`, `cancel-on-unmount`; `options` takes `preserveScroll`, `preserveState`, `preserveUrl`, `replace`, `only`, `except`, `reset`. These last three control partial reloads, not partial submission. `disable-while-processing` makes the form inert for styling and interaction. `reset-on-success` and `reset-on-error` take a boolean or field array; `set-defaults-on-success` updates defaults. Unmount normally does not cancel a modal form request; `cancel-on-unmount` does. Form cancellation is available in v3.7+.

Slot and Vue ref expose `errors`, `hasErrors`, `processing`, `progress`, `wasSuccessful`, `recentlySuccessful`, `isDirty`, `setError`, `clearErrors`, `resetAndClearErrors`, `defaults`, `reset`, `submit`, `cancel`. Component `defaults()` takes no arguments and adopts every current field, unlike helper defaults. `useFormContext()` gives descendants the same state and methods; it may be absent outside a parent. Vue events are `before`, `start`, `progress`, `success`, `error`, `finish`, `cancel`, `cancelToken`. The component and context accept type generics.

`useForm(data)`, `useForm(key, data)`, `useForm(method, url, data)` and `useForm(wayfinder, data)` return reactive form fields. A key remembers data and errors in history; `dontRemember(...fields)` excludes sensitive fields and avoids password-manager prompts triggered by history writes. Submit using `submit(method, url, options)`, `submit(wayfinder, options)`, or `get/post/put/patch/delete/query(url, options)`; endpoint-bound forms also support `submit()`. Options include normal visit callbacks and scroll/state settings. `transform(fn)` changes outgoing data; `processing` prevents duplicate submissions; `progress.percentage` tracks uploads. `errors`, `hasErrors`, `isDirty`, `wasSuccessful`, `recentlySuccessful` are reactive; the last defaults to 2000 ms, configured with `form.recentlySuccessfulDuration`. `setError(field, message)` or `setError(object)` changes the form only, not page props; `clearErrors(...fields)`, `reset(...fields)` and `resetAndClearErrors(...fields)` act on all when no fields are supplied. `defaults()`, `defaults(field, value)`, `defaults(object)` alter reset baselines. `cancel()` aborts submission. `optimistic(fn)` supports optimistic changes.

Precognition requires server support. The v3 page says Precognition is built in, so the separate laravel-precognition package can be removed; the method-and-URL constructor also supports compatibility with that package. The component uses its action/method; helper enables it using `withPrecognition(method, url)` or `withPrecognition(wayfinder)`, or by binding endpoint in `useForm`. `validate(field, options)`, `validate({only: [fields], ...options})`, `touch(...fields)`, `touched(field)` or `touched()`, `valid(field)`, `invalid(field)`, and `validating` support live validation; `validate()` validates touched fields, and reset clears their touched state. Field validation requires a changed value and completed response before valid/invalid state. Callbacks: `onSuccess()`, `onValidationError(response)`, `onBeforeValidation(newRequest, oldRequest)` (false prevents), `onFinish()`. First validation request is immediate; subsequent requests debounce for 1500 ms by default, configurable with component `validation-timeout` or helper `setValidationTimeout(ms)`. Files are excluded by default; opt in via `validate-files` or `validateFiles()`. First message per field is default; `with-all-errors` or `withAllErrors()` retains arrays.

The page also shows manual `router.post(url, data)` with reactive Vue state, and explicitly permits plain fetch/XHR or `useHttp` for non-Inertia requests. In v3, processing/progress remain set until `onFinish`; Form generics are listed as an improvement, and `cancel()` on the component is marked v3.7+. See the [upgrade guide](https://inertiajs.com/docs/v3/getting-started/upgrade-guide).

## File uploads

[File uploads](https://inertiajs.com/docs/v3/the-basics/file-uploads) describes automatic conversion to multipart `FormData` for any file, including nested files. `router.post(url, data, { forceFormData: true })` forces conversion even without files. Vue `useForm({ name: null, avatar: null })`, assigning `event.target.files[0]` then `form.post('/users')`, exposes `form.progress.percentage` for a `<progress max="100">`. Some server frameworks cannot accept multipart PUT/PATCH/DELETE; POST and include `_method: 'put'` or `'patch'` for Laravel method spoofing. The v2 page already describes automatic conversion, forced FormData and spoofing; no change is asserted for these behaviors.

## Validation

[Validation](https://inertiajs.com/docs/v3/the-basics/validation) explains the Inertia visit protocol: Laravel validation redirects back, flashes errors, and its adapter shares `errors` in page props. Inertia checks `page.props.errors`; errors trigger `onError` instead of `onSuccess`. Unlike a JSON API, do not manually catch a 422 for an Inertia visit. The component state is preserved by default for post, put, patch, delete and query, so old inputs stay populated. The adapter normally sends the first error per field; in its middleware `protected $withAllErrors = true;` sends arrays, and TypeScript can be configured accordingly. Example display: `<p v-if="errors.email">{{ errors.email }}</p>` or iterate an array.

Two unrelated forms with a `name` field can display each other’s page-level error. Use `router.post('/companies', data, { errorBag: 'createCompany' })` and another bag for the other form; errors arrive under `page.props.errors.createCompany`. The form helper scopes errors to its own instance so does not require bags for this problem. The v2 page also documents redirect-based validation, preserved state, error bags and `$withAllErrors`; the v3 page adds QUERY to the listed preserved methods.

## HTTP requests

[HTTP requests](https://inertiajs.com/docs/v3/the-basics/http-requests) introduces `useHttp` for JSON endpoints without visits or page lifecycle. `useHttp(data)`, `useHttp(key, data)`, and endpoint-bound `useHttp(method, url, data)` are described. Vue `http.get/post/put/patch/delete/query(url, options)` and `http.submit(method, url, options)` return promises of parsed JSON; bound endpoints allow `submit()`. Separate instances prevent state collisions. Reactive fields: `errors`, `hasErrors`, `processing`, `progress` (null or object including percentage and total), `wasSuccessful`, `recentlySuccessful` (two seconds), `isDirty`. A 422 is parsed to errors; first message per field is default and `withAllErrors()` retains arrays. Files automatically use multipart and update progress; `cancel()` aborts. `optimistic(data => partialUpdate)` applies synchronously and rolls back on failure. Remember key stores data and errors in history; `dontRemember(...fields)` excludes secrets.

Callbacks on submit options: `onBefore()` (return false to cancel), `onStart()`, `onProgress(progress)`, `onSuccess(data, response)`, `onError(errors)`, `onHttpException(response)`, `onNetworkError(error)`, `onCancel()`, `onFinish()`. Response exposes `status`, `data`, `headers`; HTTP exception handles non-422 HTTP failures, network callback receives an Error. `withPrecognition(method, url)` enables `validate`, `touch`, `touched`, `valid`, `invalid` with the forms semantics. Example: `const http = useHttp({ query: '' }); http.get('/api/search', { onSuccess: (data, response) => console.log(response.status) })`. Laravel may return a normal JSON response for this separate endpoint. The [upgrade guide](https://inertiajs.com/docs/v3/getting-started/upgrade-guide) explicitly identifies `useHttp` as new in v3.

## CSRF protection

[CSRF protection](https://inertiajs.com/docs/v3/security/csrf-protection) requires tokens on POST, PUT, PATCH, DELETE and QUERY with CSRF-protected servers. Laravel handles Inertia requests automatically; omit the `csrf-token` meta tag because it prevents refreshing. Built-in HTTP client reads `XSRF-TOKEN` cookie and sends `X-XSRF-TOKEN` header; customize through `createInertiaApp({ http: { xsrfCookieName: 'MY-XSRF-TOKEN', xsrfHeaderName: 'X-MY-XSRF-TOKEN' } })`. Alternatively share a token prop and include `_token` in `router.post` data, though the cookie/header mechanism is recommended.

A Laravel TokenMismatchException yields 419, otherwise shown as a non-Inertia modal; the page recommends `$exceptions->respond(function (Response $response) { if ($response->getStatusCode() === 419) return back()->with(['message' => 'The page expired, please try again.']); return $response; });` in `bootstrap/app.php`, with flash data shared. V2 used Axios for XSRF; v3 uses built-in XHR, per the upgrade guide.

## Events

[Events](https://inertiajs.com/docs/v3/advanced/events) documents `router.on(name, callback)` and `router.once(name, callback)`, both returning an unsubscribe function; `once` removes itself after first call. Vue can pass the unsubscribe to `onUnmounted`. Native equivalents are `document.addEventListener('inertia:start', listener)` and `removeEventListener`. Cancel `before`, `httpException`, `networkError`, `location`, `live` with `event.preventDefault()` or return false from a router listener. Browsers cannot cancel native popstate, so this cannot prevent history back/forward.

Events and payloads: `before` and `start` expose `detail.visit`; `progress` exposes `detail.progress.percentage`; `success` exposes `detail.page` and excludes history and validation errors; `flash` exposes `detail.flash`; `error` exposes `detail.errors`; `httpException` exposes `detail.response` for any non-Inertia response, including 200, 400 or 500, and cancellation suppresses its modal; `networkError` exposes `detail.error` for network or component resolution errors, and cancellation suppresses the throw. HTTP errors are not network errors. `finish` exposes visit; `navigate` exposes page and, v3.9+, type `initial`, `visit`, or `history`; `location` (v3.6+) exposes `url`, `versionChange` on forced navigation, including `Inertia::location()` or asset changes; `prefetching` and `prefetched` expose visit; `live` exposes refreshed props, channel, event name and payload. Except the listed cancelable events, the documented events cannot be canceled. `router.on('before', () => confirm('Continue?'))` is the Vue example. Laravel can trigger the location case via `Inertia::location($url)`.

V3 renames v2 `invalid` to `httpException` and `exception` to `networkError`; new per-visit `onHttpException(response)` and `onNetworkError(error)` are described in the upgrade guide. Returning false from the former prevents error-page navigation.

## Error handling

[Error handling](https://inertiajs.com/docs/v3/advanced/error-handling) says development shows non-Inertia responses in a modal; `createInertiaApp({ nonce })` supports a CSP that otherwise blocks injected styles. Production should render an Inertia error page. In a service provider, `Inertia::handleExceptionsUsing(function (ExceptionResponse $response) { if (in_array($response->statusCode(), [403, 404, 500, 503])) return $response->render('ErrorPage', ['status' => $response->statusCode()])->withSharedData(); })`. `ExceptionResponse` exposes readonly `exception`, `request`, `response`; `render($component, $props)`, `withSharedData()`, `usingMiddleware($class)`, `rootView($view)`, `statusCode()`. A null return falls through to Laravel. Exceptions outside middleware lack shared props/root view unless explicitly resolved; middleware is normally found automatically. Vue error page receives status and maps it to title and description.

Alternatively register `$exceptions->respond(function (Response $response, Throwable $exception, Request $request) { ... })` in `bootstrap/app.php`; outside local/testing render `Inertia::render('ErrorPage', ['status' => $response->getStatusCode()])->toResponse($request)->setStatusCode($response->getStatusCode())`, otherwise return original response. The upgrade guide identifies `handleExceptionsUsing` as the improved v3 exception handling; v2 describes manual exception handling.

## Progress indicators

[Progress indicators](https://inertiajs.com/docs/v3/advanced/progress-indicators) explains the top bar for visits; async requests do not show it by default. `createInertiaApp({ progress: { delay: 250, color: '#29d', includeCSS: true, showSpinner: false } })` gives the defaults; `progress: false` disables it and a CSP `nonce` permits injected styles. Vue `progress.start()`, `set(fraction)`, `finish()`, `reset()`, `remove()`, `hide()`, `reveal(force?)`, `isStarted()`, `getStatus()` control it; status can be null. `hide()` increments a visibility counter, `reveal()` decrements it, and `reveal(true)` bypasses it; prefetch uses this to suppress a bar. Programmatic progress is unavailable when the default indicator is disabled.

Custom NProgress implementation listens to router start/progress/finish; delay start 250 ms, clear timeout on finish, check `isStarted()` before progress/finish to avoid flashing, set upload percentage to 90% of its fraction, complete on completed, reset to zero on interrupted, finish and remove on cancelled. `router.get('/settings', {}, { showProgress: false })` hides the bar; `{ async: true }` also hides it by default, while `{ async: true, showProgress: true }` shows it. V3 removes `hideProgress()`/`revealProgress()` exports in favor of the progress object; v2 already documented a default progress bar.

## Explicit v3 changes

The [upgrade guide](https://inertiajs.com/docs/v3/getting-started/upgrade-guide) identifies new standalone `useHttp`, built-in XHR and interceptors in place of bundled Axios, and exception rendering. Global events `invalid` and `exception` were renamed `httpException` and `networkError`; per-visit `onHttpException` and `onNetworkError` are new. `router.cancel()` becomes `router.cancelAll()`, which defaults to canceling sync, async and prefetch. `hideProgress()` and `revealProgress()` exports become `progress.hide()` and `progress.reveal()`. `useForm` processing and progress reset in `onFinish`, not on receiving the response.

## In this project

Use Wayfinder route objects with `<Form>`, `useForm`, or an Inertia visit. Submit page changes through
`usePageActions()` from `@shared/usePageActions` when they need the app's standard feedback, and read one-time responses from
`page.flash`. Name the props a write changes in `only` when the action redirects back to the same page.

Use page props and partial reloads for browser page data. The separate machine, terminal, and sign-in
protocols have their own request clients.
