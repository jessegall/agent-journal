import type { InjectionKey } from "vue";
import type { CreationFieldData } from "@/generated/types/core";

/**
 * What a field of a creation form holds: a text, the chosen values, a list of entries, or files.
 */
export type CreationValue = string | string[] | Record<string, string>[] | File[];

/**
 * The dialog's answer to whether a field can be changed now: a switch is off and fixed while the switch it needs is off.
 */
export const FIELD_DISABLED: InjectionKey<(field: CreationFieldData) => boolean> = Symbol("fieldDisabled");
