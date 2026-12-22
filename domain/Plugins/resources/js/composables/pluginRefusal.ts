import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";
import type { PluginRefusalData } from "@generated/types/plugins";

/** The flash value the server gives why a change of a plugin was refused in. */
export const REFUSAL_NAME = "pluginRefusal";

/** Why the last change of the page was refused; null while it was not. */
export function usePluginRefusal(): ComputedRef<PluginRefusalData | null> {
    const page = usePage();

    return computed(() => refusalIn(page.flash));
}

/** The refusal among the flashed values of a page. */
export function refusalIn(flash: unknown): PluginRefusalData | null {
    const values = flash as Record<string, PluginRefusalData> | null | undefined;

    return values?.[REFUSAL_NAME] ?? null;
}
