import type { InjectionKey, Ref } from "vue";

/** Whether the card that folds stands open, for the body under it, which stays in the page while the card is folded. */
export const recordCardOpenKey: InjectionKey<Ref<boolean>> = Symbol("recordCardOpen");
