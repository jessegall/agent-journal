import type { Component } from "vue";
import roots from "@/generated/domain-roots.json";

/**
 * The content each type of record shows in a side panel: panels/<Name>.vue in the folder of the owner that the record
 * type names, found as pages are, so no owner imports another's. documents.document is the Documents domain's
 * panels/Document.vue.
 */
const CONTENT = {
    ...import.meta.glob<{ default: Component }>("../../*/panels/*.vue"),
    ...import.meta.glob<{ default: Component }>("../../../../domain/*/resources/js/panels/*.vue"),
};

const OWNER_ROOTS: Record<string, string> = roots.owners;

function fileOf(recordType: string): string | null {
    const [owner, name] = recordType.split(".");
    const root = owner === undefined ? undefined : OWNER_ROOTS[owner];
    if (root === undefined || name === undefined) return null;

    const words = name.split(/[-_]+/).map((word) => word.charAt(0).toUpperCase() + word.slice(1));

    return `${root.replace(/^resources\/js/, "")}/panels/${words.join("")}.vue`;
}

/**
 * The loader of the record type's panel content; none when its owner shows no such panel.
 */
export function panelContentOf(recordType: string): (() => Promise<{ default: Component }>) | null {
    const file = fileOf(recordType);
    const path = file === null ? undefined : Object.keys(CONTENT).find((candidate) => candidate.endsWith(file));

    return path === undefined ? null : (CONTENT[path] as () => Promise<{ default: Component }>);
}
