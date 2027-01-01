import type { ShownCardData } from "@generated/types/questions";

/**
 * Whether a picture is more than twice as high as it is wide, so only its top shows at first.
 */
export function isTall({ width, height }: Pick<ShownCardData, "width" | "height">): boolean {
    return width !== null && height !== null && height > width * 2;
}
