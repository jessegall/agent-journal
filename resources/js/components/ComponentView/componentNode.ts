import { renderers, type ComponentNode } from "@/generated/types/component-nodes";

export function isComponentNode(value: unknown): value is ComponentNode {
    return typeof value === "object"
        && value !== null
        && "renderer" in value
        && typeof value.renderer === "string"
        && Object.hasOwn(renderers, value.renderer);
}

/** The parts a node holds, or none for a node that holds no parts. */
export function childrenOf(node: ComponentNode | undefined): ComponentNode[] {
    return node !== undefined && "children" in node && Array.isArray(node.children) ? node.children : [];
}

/** The text a node shows, or null for a node that shows none. */
export function textOf(node: ComponentNode | undefined): string | null {
    return node !== undefined && "text" in node && typeof node.text === "string" ? node.text : null;
}

/** The line under a node's text, or null for a node that has none. */
export function detailOf(node: ComponentNode | undefined): string | null {
    return node !== undefined && "detail" in node && typeof node.detail === "string" ? node.detail : null;
}

/** The style a node is drawn in, or null for a node that has no styles. */
export function styleOf(node: ComponentNode | undefined): string | null {
    return node !== undefined && "style" in node && typeof node.style === "string" ? node.style : null;
}
