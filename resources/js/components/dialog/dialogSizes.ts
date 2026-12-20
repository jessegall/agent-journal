import type { DialogHeight } from "@generated/types/core";

/** How wide a dialog is: a few facts, a form or steps, output or a long text. */
export type DialogSize = "sm" | "md" | "lg";

/** How high the body of a dialog is: as high as its content, or one height that is known before it is read. */
export type BodyHeight = "hug" | DialogHeight;
