import { usePage } from "@inertiajs/vue3";
import { computed, inject, provide, ref, watch } from "vue";
import { useAppContext } from "@/framework/appContext";
import { useHostProp } from "@/framework/hostProp";
import { useWindowInstanceKey } from "@/framework/useWindowQuery";
import { useSlotPath } from "@/framework/slotPath";
import { windowIdentity } from "@/framework/windowState";
import type { InjectionKey, Ref } from "vue";

const APPENDING: InjectionKey<Ref<string | null>> = Symbol("journal.list-append");

/**
 * Lets a layout's Show more notify its rows that the next read adds to them instead of replacing them.
 */
export function provideListPaging(): void {
  const pending = ref<string | null>(null);
  watch(useListIdentity(), () => (pending.value = null), {
    flush: "sync",
  });
  provide(APPENDING, pending);
}

/**
 * The list receiving the rows from Show more.
 */
export function useAppendTarget(): Ref<string | null> {
  return inject(APPENDING, ref(null));
}

/**
 * Identifies the active list independently of its cursor and the query of other panes.
 */
export function useListIdentity() {
  const page = usePage();
  const { viewer } = useAppContext();
  const host = useHostProp();
  const windowKey = useWindowInstanceKey();
  const slot = useSlotPath();

  return computed(() => {
    const url = new URL(page.url ?? "/", "http://journal.local");
    const filters = [...url.searchParams].filter(([name]) => name !== "after");

    return JSON.stringify([
      viewer.value?.id,
      host,
      windowKey === null ? null : windowIdentity(windowKey, slot),
      url.pathname,
      filters.sort(),
    ]);
  });
}
