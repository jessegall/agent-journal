@scoped(['app/Http/**', 'routes/**', 'resources/js/**', 'domain/*/src/Http/**', 'domain/*/resources/js/**'])
# Inertia

- Inertia renders every page of the journal: a page object carries its own route and is rendered by the journal, and the page's Vue file under its owner's `pages` folder (`resources/js/<area>/pages` or `domain/<Domain>/resources/js/pages`) decides what is shown. See "Inertia v3 in this project".
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use the Inertia v3 APIs and the project conventions in "Inertia v3 in this project". Declare on-demand
  page data as an optional prop and fetch it with a partial reload naming that prop.
- Use optimistic updates with automatic rollback, layout props (`setLayoutProps`), instant visits, SSR,
  and custom exception handling where the feature calls for them.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.
@endscoped
