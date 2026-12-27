import { onScopeDispose, toValue, type MaybeRefOrGetter } from "vue";

/**
 * Does the work once nobody asked for it for a while, such as a save after the typing stops: each ask starts the wait
 * again. Work that still waits when the component goes is dropped.
 */
export function useDelayedWork<Given extends unknown[]>(
    work: (...given: Given) => void,
    milliseconds: MaybeRefOrGetter<number>,
) {
    let timer: ReturnType<typeof setTimeout> | undefined;

    function askFor(...given: Given): void {
        drop();

        timer = setTimeout(() => {
            timer = undefined;
            work(...given);
        }, toValue(milliseconds));
    }

    function drop(): void {
        clearTimeout(timer);
        timer = undefined;
    }

    function isWaiting(): boolean {
        return timer !== undefined;
    }

    onScopeDispose(drop);

    return { askFor, drop, isWaiting };
}
