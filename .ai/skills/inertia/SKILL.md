---
name: inertia
description: Build pages, windows, forms and live data the Inertia.js v3 way in this project, with Laravel and Vue; load it before you write or change a page, a window, a page prop, a partial reload, a form, a poll, a deferred or live prop, or a page test, and whenever a page loads too much, shows a skeleton forever, or bypasses Inertia.
---

# Inertia v3 in this project

Inertia is the one road between the Laravel server and the Vue pages: the server renders a page component with props,
and every later change is an Inertia visit or reload that sends back only the props it names. Fetching around it,
reading everything on every visit, or keeping server data in a store of your own breaks that road, and the page
either loads too much or shows stale data.

The full v3 catalogue, page by page with every API, sits in `references/`. Read the file for what you are writing:

| You are writing | Read |
|---|---|
| A page, a response, a redirect, a link, a visit, `router.*` | `references/core-pages-and-visits.md` |
| Props: shared, flash, partial reloads, deferred, merge, once, infinite scroll, load when visible, polling, prefetch, remember, optimistic, live | `references/data-and-props.md` |
| A form, an upload, validation, a plain HTTP call (`useHttp`), CSRF, events, errors, progress | `references/forms-and-http.md` |
| Layouts, scroll, history encryption, versioning, code splitting, auth, SSR, testing, TypeScript | `references/advanced-setup-and-testing.md` |

Each file ends with how this project does it today, with file and line, so you extend what exists.

## Read the docs first

When Inertia does something you did not expect, read its documentation before you guess or work around it: the
index of every page is https://inertiajs.com/docs/llms.txt, and each page is at https://inertiajs.com/docs/v3/<area>/<page>
(for example https://inertiajs.com/docs/v3/data-props/deferred-props and https://inertiajs.com/docs/v3/the-basics/links).
The answer is usually an Inertia feature that already does the job.

## The rules

**1. A page reads only what it shows.** Include the visible props on the initial visit. For data belonging to
one page that appears on demand, declare an `OptionalProp|T` property with `#[DataResolver(Reader::class)]`.
When the user opens it, call `router.reload({ only: ["propName"], preserveErrors: true })`. Pass input in
the reload's `data` option when the resolver needs it. Use a loader for reads that must work from any page.

**2. Choose the prop kind by when it is needed.**

| Needed | Server | Client |
|---|---|---|
| Sent with the page | `ClosureLazy|T` with its resolver | `defineProps` |
| Only when asked for | `OptionalProp|T` with its resolver | `router.reload({ only: [...] })` or `<WhenVisible data="...">` |
| On every visit, even a partial one | `Inertia::always($value)` | — |
| After the page shows | `DeferProp|T` with its resolver | `<Deferred data="...">` with `#fallback` |
| Added to what is there | `Inertia::merge(...)`, `->append('data', matchOn: 'id')` | `router.reload({ only, reset })` |
| Once per client, across pages | `Inertia::once(...)`, `->until(...)` | — |
| Kept current by events | `LiveProp|T` with `#[DataResolver(Reader::class, invalidatedBy: LiveEvents::PAGE_CHANGES)]` | `useProp("propName")` |

`Inertia::lazy()` is gone in v3; use `optional`. A deferred prop without `rescue: true` turns its exception into an
error response; with it, the prop is left out and the `#rescue` slot offers a reload.

**3. Reloads keep their errors.** Laravel shares `errors` on every response, so a partial reload can wipe a form's
validation errors: pass `preserveErrors: true` when the reload is not the form's own submit.

**4. Use Inertia for page requests.** Write through an Inertia visit or `<Form>`/`useForm` and refresh page props
through `router.reload`. Use the generated descriptors in `@shared/loaders` for reads callable from any page.
Use Wayfinder route objects for journal navigation.

**5. Writes are visits that redirect.** A controller that changes something answers a redirect (303 after a
non-GET); one-time data rides `Inertia::flash(...)`, read with `usePage().flash` or `onFlash`, never a shared prop
that history would keep. A keyed write sends its request key as the `Idempotency-Key` header
(`resources/js/framework/keyedPost.ts`).

**6. Optimistic updates roll back on failure.** `router.optimistic(props => ...)`, `<Form :optimistic>` or
`useForm(...).optimistic(...)` change the page at once; the server's answer wins on success, and validation errors,
server failures and interruptions restore the snapshot. Return only the top-level props you change.

**7. Poll and scroll with Inertia's tools.** `usePoll(ms, { only: [...] }, { mode: 'rest', background: 'pause' })`
stops on unmount and pauses in hidden tabs; `<InfiniteScroll data="...">` with `Inertia::scroll(...)` pages a list.
A hand-written `setInterval` or cursor loop needs a reason the tool cannot meet, written beside it.

**8. Layouts persist; state that is not a prop is remembered.** A persistent layout keeps its own state across
visits; `setLayoutProps` passes it page values. Local form state that must survive back and forward uses
`useRemember` or `useForm('Key', data)`; leave secrets out with `dontRemember()`.

**9. A prop that builds itself provides itself.** A small prop value that needs its context to become data implements
`Inertia\ProvidesInertiaProperty`: `toInertiaProperty(PropertyContext $context): mixed`, where `$context->key` is
its prop's name, `$context->props` the page's props and `$context->request` the request (a back link that keeps the
list query of the request; a value merged with a shared prop through `Inertia::getShared($context->key, [])`). A group
of props several pages repeat implements `Inertia\ProvidesInertiaProperties`: `toInertiaProperties(RenderContext
$context): array` with `$context->component` and `$context->request`, passed under a numeric key or to `->with()`
(`Inertia::render('Tasks/Index', [$draftOffer, 'tasks' => ...])`). A page object, a Spatie Data, stays Arrayable:
`render()` turns an Arrayable into its array before it looks for `ProvidesInertiaProperties`, so a page object needs
neither interface (https://inertiajs.com/docs/v3/the-basics/responses).

## Live props

- Declare the live value on the page with a `LiveProp|T` type and a
  `#[DataResolver(Reader::class, invalidatedBy: LiveEvents::PAGE_CHANGES)]` attribute. Select the events that affect the value.
- Configure Echo once using `configureEcho` with Laravel's Vue Echo package and wire
  `createInertiaApp({ live: echo() })` with Inertia's Echo adapter. If the bootstrap already has an Echo instance,
  pass that instance to the built-in adapter. Inertia manages subscriptions and refreshes.
- Use `useProp("propName")` for `value`, `loading`, and `loaded`. Return `false` from a
  `router.on("live", ...)` listener when the user needs to apply the update later. Then reload the held props
  with `router.reload({ only })`.
- Use `router.replaceProp`, `router.appendToProp`, or `router.prependToProp` for local prop changes. Supply
  small request options such as a correlation `uniqueId` to `router.reload` and leave the visit to Inertia.

## Pages in this project

- A page is a controller that renders its page object: one `#[TypeScript]` Spatie Data class per page in
  `app/Http/Pages/<Area>` or the domain's `src/Http/Pages`. Declare what the page sends on its properties.
  Choose the prop type according to when Inertia should read it, and attach its resolver.
- The Vue page lives in its owner's `pages` folder and decides what is shown; its props are typed from the page
  object's generated type. The server sends texts and layout configuration too, and names a component only where a layout asks for one
  (a list page's own row, `ListPage::rowComponent()`), never a window, slot or layout.

## Testing a page

Test a page through the test journal, asserting with Inertia's fluent page assertions:

```php
$response->assertInertia(fn (Assert $page) => $page
    ->component('Users/Index')
    ->has('users', 5)
    ->missing('permissions')                                   // optional: not built on the visit
    ->reloadOnly('permissions', fn (Assert $reload) => $reload->has('permissions'))
    ->loadDeferredProps('attributes', fn (Assert $deferred) => $deferred->has('roles')));
```

`has`, `where`, `missing` and `etc()` work on dot paths; `inertiaProps('key')` returns a prop; `assertInertiaFlash` checks
a redirect's flash. A test proves the first rule by asserting that an optional prop is missing on the visit and present on its
reload. Disable SSR in tests (`Inertia::disableSsr()`).

## Before you finish

- Does the first visit build anything that is not on screen? Make it optional.
- Does every switch reload only the part that changed, with `only` and the data it needs?
- Did any server data travel outside an Inertia visit, reload, `useHttp` call or loader?
- Is there a page test that a hidden part is missing on the visit and arrives on its reload?
