import { inject, provide, ref } from "vue";
import type { InjectionKey, Ref } from "vue";

const CHOOSING: InjectionKey<Ref<string | null>> = Symbol("journal.layout-choosing");

/**
 * Lets a list beside a reader say which row was just chosen, so the row shows as current at once and the reader shows
 * its skeleton until the server's answer replaces both; null while nothing waits.
 */
export function provideLayoutChoosing(): Ref<string | null> {
  const chosen = ref<string | null>(null);
  provide(CHOOSING, chosen);

  return chosen;
}

/**
 * The row a list beside a reader was just told to show, or null; a list with no reader beside it keeps its own.
 */
export function useLayoutChoosing(): Ref<string | null> {
  return inject(CHOOSING, ref(null));
}
