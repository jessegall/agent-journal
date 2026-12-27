import { onBeforeUnmount, shallowRef, type ShallowRef } from "vue";
import { REDRAW_TIME } from "./useKeptContent";

type KeptValue = { value: ShallowRef<unknown>; holders: number };

const keptValues = new Map<string, KeptValue>();

/**
 * A value of a window that stays while the page draws the same window again in another place. One that was closed starts
 * with the first value again.
 */
export function useKeptValue<Value>(key: string, first: Value): ShallowRef<Value> {
    const kept = keptValues.get(key) ?? { value: shallowRef<unknown>(first), holders: 0 };

    kept.holders += 1;
    keptValues.set(key, kept);

    onBeforeUnmount(() => {
        kept.holders -= 1;

        setTimeout(() => forget(key, kept), REDRAW_TIME);
    });

    return kept.value as ShallowRef<Value>;
}

function forget(key: string, kept: KeptValue): void {
    if (kept.holders === 0 && keptValues.get(key) === kept) keptValues.delete(key);
}
