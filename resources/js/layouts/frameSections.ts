import type { Component } from "vue";

type ComponentModule = { default: Component };

// The part a domain adds to the frame around every page: its layouts/FrameSection.vue, found as pages are, so the frame names no domain.
const sections = {
    ...import.meta.glob<ComponentModule>("../../../domain/*/resources/js/layouts/FrameSection.vue", { eager: true }),
    ...import.meta.glob<ComponentModule>("../../../domain/Core/*/resources/js/layouts/FrameSection.vue", {
        eager: true,
    }),
};

/**
 * Every installed domain's part of the frame around all pages, in the order of their folders.
 */
export const frameSections: Component[] = Object.keys(sections)
    .sort()
    .map((path) => sections[path]!.default);
