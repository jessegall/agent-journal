import type { Component } from "vue";

type IconModule = { default: Component };

// An extension's icons are small and drawn in menus and lists, so they come with the page instead of being fetched.
const modules = import.meta.glob<IconModule>("../../../../vendor/*/*/resources/js/exports/icons/*.vue", {
    eager: true,
});

/** Each icon by its name: the package's name, a colon and the file's name in lower case with dashes. */
export function iconsByName(found: Record<string, IconModule>): Map<string, Component> {
    return new Map(
        Object.entries(found).flatMap(([path, module]) => {
            const match = /vendor\/[^/]+\/([^/]+)\/resources\/js\/exports\/icons\/(.+)\.vue$/.exec(path);

            if (match === null) return [];

            const [, owner, file] = match;

            return [[`${owner}:${dashed(file)}`, module.default] as const];
        }),
    );
}

function dashed(file: string): string {
    return file.replace(/([a-z0-9])([A-Z])/g, "$1-$2").toLowerCase();
}

export const extensionIcons = iconsByName(modules);
