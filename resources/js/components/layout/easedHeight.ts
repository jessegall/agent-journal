import type { InjectionKey, Ref } from "vue";

/** How many times an EasedHeight has finished easing to a new height, so content inside it can wait for that. */
export const easedHeightSettlesKey: InjectionKey<Readonly<Ref<number>>> = Symbol("easedHeightSettles");
