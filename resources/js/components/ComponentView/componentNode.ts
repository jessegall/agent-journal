import { renderers, type ComponentNode } from "@/generated/types/component-nodes";

export function isComponentNode(value: unknown): value is ComponentNode {
    return typeof value === "object"
        && value !== null
        && "renderer" in value
        && typeof value.renderer === "string"
        && Object.hasOwn(renderers, value.renderer);
}
