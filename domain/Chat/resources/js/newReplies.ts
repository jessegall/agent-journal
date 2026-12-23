import type { ComputedRef, InjectionKey } from "vue";

/** The ids of the replies the reader has not left behind yet, which their lines call new. */
export const newReplies: InjectionKey<ComputedRef<ReadonlySet<string>>> = Symbol("newReplies");
