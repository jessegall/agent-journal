import { shouldIntercept } from "@inertiajs/core";
import type { ReloadOptions } from "@inertiajs/core";
import { router, usePage } from "@inertiajs/vue3";
import { inject, provide } from "vue";
import { useHostProp } from "./hostProp";
import { setWindowFields } from "./windowState";
import type { WindowFields } from "./windowState";

const WINDOW_KEY = Symbol("journal.window");
const pageChoices = new Set(["agent", "inbox", "read", "dock", "session", "tab", "open"]);
type WindowReloadOptions = Omit<ReloadOptions, "only" | "data">;

export { isWindowShown, setWindowFields } from "./windowState";

export function provideWindowKey(key: string): void {
  provide(WINDOW_KEY, key);
}

export function useIsInWindow(): boolean {
  return useWindowInstanceKey() !== null;
}

export function useWindowInstanceKey(): string | null {
  return inject<string | null>(WINDOW_KEY, null);
}

export function useViewInstance(): string | null {
  const windowKey = useWindowInstanceKey();
  const page = usePage<{ pageKey?: string }>();

  return windowKey ?? page.props.pageKey ?? null;
}

export function useWindowQueryChange(): (changes: Record<string, string | undefined>) => string {
  const page = usePage();
  const key = useWindowInstanceKey();

  return (changes) => {
    const url = new URL(page.url, "http://journal.local");

    for (const [name, value] of Object.entries(changes)) {
      if (key !== null || pageChoices.has(name)) {
        continue;
      }

      if (value === undefined || value === "") {
        url.searchParams.delete(name);
        continue;
      }

      url.searchParams.set(name, value);
    }

    return `${url.pathname}${url.search}`;
  };
}

export function reloadWindow(
  prop: string,
  key: string | null,
  values: WindowFields,
  options: WindowReloadOptions = {},
): void {
  if (key !== null) {
    setWindowFields(key, values);
    router.reload({ only: [prop], ...options });
    return;
  }

  router.reload({ only: [prop], data: values, ...options });
}

export function useWindowReload(): (values: WindowFields, options?: WindowReloadOptions) => void {
  const key = useWindowInstanceKey();
  const page = usePage<{ pageKey?: string }>();
  const prop = useHostProp();

  return (values, options) => {
    if (key !== null) {
      reloadWindow(prop, key, values, options);
      return;
    }

    const entries = Object.entries(values);
    const choices = entries.filter(([field]) => pageChoices.has(field));
    const pageKey = page.props.pageKey;

    if (choices.length > 0 && pageKey !== undefined) {
      setWindowFields(pageKey, Object.fromEntries(choices));
    }

    const query = Object.fromEntries(entries.filter(([field]) => !pageChoices.has(field)));
    reloadWindow(prop, null, query, options);
  };
}

export function useWindowQueryClick(): (event: MouseEvent, query: WindowFields) => void {
  const reload = useWindowReload();

  return (event, query) => {
    if (shouldIntercept(event)) {
      event.preventDefault();
      reload(query);
    }
  };
}
