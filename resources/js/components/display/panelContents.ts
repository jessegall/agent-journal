import type { Component } from "vue";

/**
 * The content each type of record shows in a side panel: panels/<Name>.vue in the folder of the owner that the record
 * type names, found as pages are, so no owner imports another's. documents.document is the Documents domain's
 * panels/Document.vue.
 */
const CONTENT = {
    ...import.meta.glob<{ default: Component }>("../../*/panels/*.vue"),
    ...import.meta.glob<{ default: Component }>("../../../../domain/*/resources/js/panels/*.vue"),
    ...import.meta.glob<{ default: Component }>("../../../../domain/core/*/resources/js/panels/*.vue"),
};

/**
 * The owner a panel file belongs to, in kebab case: the domain folder it sits in, or the shell folder for core.
 */
function ownerOf(path: string): string | undefined {
    const folder = /\/domain\/([^/]+)\/resources\/js\/panels\//.exec(path)?.[1] ?? /^\.\.\/\.\.\/([^/]+)\/panels\//.exec(path)?.[1];

    return folder?.replace(/([a-z0-9])([A-Z])/g, "$1-$2").toLowerCase();
}

/**
 * The panel file's name for a record type's name: note-list becomes NoteList.vue.
 */
function fileNameOf(name: string): string {
    const words = name.split(/[-_]+/).map((word) => word.charAt(0).toUpperCase() + word.slice(1));

    return `/panels/${words.join("")}.vue`;
}

/**
 * The loader of the record type's panel content; none when its owner shows no such panel.
 */
export function panelContentOf(recordType: string): (() => Promise<{ default: Component }>) | null {
    const [owner, name] = recordType.split(".");
    if (owner === undefined || name === undefined) return null;

    const file = fileNameOf(name);
    const path = Object.keys(CONTENT).find((candidate) => ownerOf(candidate) === owner && candidate.endsWith(file));

    return path === undefined ? null : (CONTENT[path] as () => Promise<{ default: Component }>);
}
