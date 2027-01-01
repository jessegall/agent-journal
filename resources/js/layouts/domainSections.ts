import { defineAsyncComponent, type Component } from "vue";
import { domainOwnerOf } from "@shared/domainOwner";

type ComponentModule = { default: Component };

export type SectionLocation = "frame" | "shell" | "shell-footer";

// The part a domain adds to the frame around every page (layouts/FrameSection.vue), above the pages of the sidebar
// (layouts/ShellSection.vue) and to its foot (layouts/ShellFooterSection.vue), found as pages are, so the shell names no
// domain. A part loads only when its domain runs.
const placed: Record<SectionLocation, Record<string, () => Promise<ComponentModule>>> = {
    frame: {
        ...import.meta.glob<ComponentModule>("../../../domain/*/resources/js/layouts/FrameSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../domain/Core/*/resources/js/layouts/FrameSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../vendor/*/*/resources/js/layouts/FrameSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../vendor/*/*/domain/*/resources/js/layouts/FrameSection.vue"),
    },
    shell: {
        ...import.meta.glob<ComponentModule>("../../../domain/*/resources/js/layouts/ShellSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../domain/Core/*/resources/js/layouts/ShellSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../vendor/*/*/resources/js/layouts/ShellSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../vendor/*/*/domain/*/resources/js/layouts/ShellSection.vue"),
    },
    "shell-footer": {
        ...import.meta.glob<ComponentModule>("../../../domain/*/resources/js/layouts/ShellFooterSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../domain/Core/*/resources/js/layouts/ShellFooterSection.vue"),
        ...import.meta.glob<ComponentModule>("../../../vendor/*/*/resources/js/layouts/ShellFooterSection.vue"),
        ...import.meta.glob<ComponentModule>(
            "../../../vendor/*/*/domain/*/resources/js/layouts/ShellFooterSection.vue",
        ),
    },
};

const madeSections = new Map<string, Component>();

function sectionAt(path: string, load: () => Promise<ComponentModule>): Component {
    const made = madeSections.get(path) ?? defineAsyncComponent(load);
    madeSections.set(path, made);

    return made;
}

/** The parts of one place that the domains that run add, in the order of their folders. */
export function sectionsFor(location: SectionLocation, owners: readonly string[]): Component[] {
    return Object.keys(placed[location])
        .sort()
        .filter((path) => owners.includes(domainOwnerOf(path)))
        .map((path) => sectionAt(path, placed[location][path]!));
}
