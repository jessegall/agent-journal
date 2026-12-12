import type { Component } from "vue";

type ComponentModule = { default: Component };

// The section a domain adds to the top bar's actions: its layouts/ShellSection.vue, found as pages are, so the shell names no domain.
const sections = {
    ...import.meta.glob<ComponentModule>("../../../domain/*/resources/js/layouts/ShellSection.vue", { eager: true }),
    ...import.meta.glob<ComponentModule>("../../../domain/Core/*/resources/js/layouts/ShellSection.vue", {
        eager: true,
    }),
};

/**
 * Every installed domain's section of the top bar, in the order of their folders.
 */
export const shellSections: Component[] = Object.keys(sections)
    .sort()
    .map((path) => sections[path]!.default);
