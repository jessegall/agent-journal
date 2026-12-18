# Inertia v3 in this project

Laravel Boost writes `.claude/skills/inertia-vue-development/SKILL.md` from Inertia's own skill, and this guideline
comes first. It holds the corrections to that skill, checked against `@inertiajs/vue3` 3.11.0 in
node_modules, and this project's rule for pages.

## Pages change and read only through Inertia

- A page changes data through its actions: the server sends each action as a `PageActionData` (a visit, a dialog or
  a command posted to `ReaderActionAddress`), and the page's one `PageActionHost`
  (`resources/js/components/dialog/PageActionHost.vue`) runs it, with `usePageActions()` from
  `@/composables/usePageActions`; a form of its own posts with `<Form>` or `useForm`. The controller answers with a
  redirect back through `App\Http\Responses\PageActionResponder` (`back()`, `backWithNotice()`, `afterDelete()`,
  `redirectWithNotice()`), never with JSON; a refusal comes back as the page's errors. A flashed `notice` shows as a toast.
- Declare on-demand data belonging to one page as an `OptionalProp|T` property on that page object, with
  `#[DataResolver(Reader::class)]`. The component reads it with `router.reload({ only: ["propName"], preserveErrors: true })`.
- Have the controller render a `#[TypeScript]` page object. Declare the prop's generated type and use its
  `#[DataResolver(Reader::class)]` to resolve it. Use `ClosureLazy|T` for values included with the page,
  `OptionalProp|T` for values requested explicitly, and `DeferProp|T` for values fetched after the initial render.
  The server sends what is
  shown, texts and layout configuration included (see "Pages are configured by the backend"); the Vue page draws it,
  its props typed from the page object. The server names a component only where a layout asks for one, such as a list
  page's own item (`ListPageLayout::itemComponent()`), and never a window, slot or layout.
- What every page receives beside its page object is the typed app context, `App\Http\AppContext\AppContextData`, a
  page object of the same shape shared from the Inertia middleware's `share()`, read with `useAppContext()` from
  `@/framework/appContext`.
- Every link to a journal page is Inertia's `<Link>`, given a Wayfinder route object (`:href="task(7)"`); the shared
  `Button`, `MenuItem` and `TextLink` render one when given an `href`. A plain `<a>` is only for another site or a
  place on the same page.
- Use `router.visit` when code navigates to a journal page and `router.reload({ only })` when it refreshes props.
  Keep location and history writes in the framework. Page code may read the current address.
- Declare live data as a `LiveProp|T` page property with
  `#[DataResolver(Reader::class, invalidatedBy: LiveEvents::PAGE_CHANGES)]`. Choose the event group that changes the value.
  A record's list, reader and card follow the `#[ReloadSignal(...)]` on its class (see "Pages are configured by the
  backend").
- Configure Echo once with `configureEcho` when using Laravel's Vue Echo package and pass the built-in
  `echo()` transport to `createInertiaApp({ live: echo() })`. When the bootstrap already owns an Echo instance,
  give that instance to Inertia's Echo adapter. Inertia manages subscriptions and refreshes the affected props.
- Read the value and loading state with `useProp`. Use `router.on("live", ...)` to hold an update when the UI
  needs to. Apply it later with `router.reload({ only })`. Update already-loaded props locally with
  `router.replaceProp`, `router.appendToProp`, or `router.prependToProp`. Add small request options, such as a
  `uniqueId` for correlation, to the reload while Inertia continues to perform the visit.
- JSON is only for machine clients: the agent CLI's calls, the relay and the terminal's control stream. A sign-in
  challenge stays its own no-store request, so no page prop or history entry holds its secret.
- A post from a page with open state passes `only` and `preserveState`.

## Corrections to the official skill

- Deferred props: use `<Deferred data="users">` with a `#fallback` slot (the component throws without one); the
  default slot gets `{ reloading }`, and `#rescue` shows for `Inertia::defer(fn, rescue: true)`.
- `usePoll(interval, requestOptions?, pollOptions?)` returns `{ start, stop, polling }`. Use
  `background: 'throttle' | 'pause' | 'continue'`, not the deprecated `keepAlive`; `mode` is
  `'overlap' | 'cancel' | 'rest'`.
- Vue 3 pages need no single root element.
- The router snippet needs `Link` imported.
- The Vue export is `setLayoutProps` (and `resetLayoutProps`), not `useLayoutProps`. Layout props merge as dynamic,
  then the static `[Layout, { title }]` tuple, then defaults; dynamic ones reset on navigation. Use
  `defineOptions({ layout: Layout })`, never a `<Layout>` wrapper in the template, which remounts on every visit.
- Forms in v3: `useForm('post', '/url', data)`, built-in precognition (`validate`, `touch`, `withPrecognition`),
  `transform`, `dontRemember`, `wasSuccessful`, `recentlySuccessful`, `isDirty`; `processing` and `progress` reset only
  in `onFinish`. `<Form>` also takes `transform`, `options`, `error-bag`, `disable-while-processing`,
  `cancel-on-unmount`, `instant`, `validation-timeout` and `with-all-errors`, and children read it with
  `useFormContext()`.
- Flash data: `Inertia::flash()` on the server, `usePage().flash`, `onFlash`, `router.on('flash')`, `router.flash()`.
- `Inertia::once()`, `Inertia::merge()` with `router.reload({ reset: [...] })`, and `Inertia::optional()` (the v3 name
  of `lazy`).
- v3 removed Axios (use `http.onRequest`, or `axiosAdapter()` from `@inertiajs/core`); `progress.hide()` and
  `progress.reveal()` replace `hideProgress()` and `revealProgress()`; the head attribute is `data-inertia`; the
  packages are ESM only.
- `@inertiajs/vite` can generate the resolver and run SSR in dev; this project keeps a manual `resolve`, which must
  return the same component object for a page on every visit.
- Also in v3: `WhenMounted`, `router.query`, `preserveErrors`, `router.replaceProp`, `usePrefetch`, `cacheTags` and
  `<Link instant>`.
- In the `useHttp` example, name the field `term`, not `query`, which is also a method.

## Sources

`node_modules/@inertiajs/vue3/dist/index.js`, `node_modules/@inertiajs/core/types/types.d.ts`, and the Inertia v3
[live props](https://inertiajs.com/docs/v3/data-props/live-props) and
[partial reloads](https://inertiajs.com/docs/v3/data-props/partial-reloads) guides.
