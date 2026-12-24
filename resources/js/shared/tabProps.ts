import { router, usePage } from "@inertiajs/vue3";
import type { Page } from "@inertiajs/core";
import { toRaw } from "vue";

/**
 * The props that belong to the browser tab and not to the page shown, such as the chats that stand open over every page.
 */
const tabProps = new Set<string>();

/**
 * Has the props stay as they are while the viewer goes from page to page, and be read apart from any page.
 */
export function keepWithTab(...names: string[]): void {
    names.forEach((name) => tabProps.add(name));
}

/**
 * The names of the props that belong to the tab.
 */
export function namesOfTab(): string[] {
    return [...tabProps];
}

/**
 * Whether the prop, or the one the named value is in, belongs to the tab.
 */
export function belongsToTab(name: string): boolean {
    return tabProps.has(name.split(".")[0]!);
}

/**
 * Whether a read asks for props of the tab alone.
 */
export function readsTab(only: readonly string[] = []): boolean {
    return only.length > 0 && only.every(belongsToTab);
}

/**
 * Forgets values the tab holds, each named as a read names it, so no live update reads them again.
 */
export function dropFromTab(names: readonly string[]): void {
    if (names.length === 0) return;

    const isKept = (path: string): boolean => !names.some((name) => path === name || path.startsWith(`${name}.`));
    const { liveProps, scrollProps } = usePage();

    router.replace({
        props: (props: Page["props"]) => withoutValues(props, names),
        liveProps: keptOf(toRaw(liveProps), isKept),
        scrollProps: keptOf(toRaw(scrollProps), isKept),
        preserveScroll: true,
        preserveState: true,
    } as Parameters<typeof router.replace>[0]);
}

function withoutValues(props: Page["props"], names: readonly string[]): Page["props"] {
    const kept = { ...props } as Record<string, unknown>;

    for (const name of names) {
        const [sharedName, key] = name.split(".") as [string, string];
        const { [key]: _dropped, ...others } = kept[sharedName] as Record<string, unknown>;

        kept[sharedName] = others;
    }

    return kept as Page["props"];
}

function keptOf<Value>(values: Record<string, Value> = {}, isKept: (path: string) => boolean): Record<string, Value> {
    return Object.fromEntries(Object.entries(values).filter(([path]) => isKept(path)));
}
