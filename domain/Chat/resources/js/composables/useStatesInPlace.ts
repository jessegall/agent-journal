import { http } from "@inertiajs/vue3";
import { computed, onScopeDispose, shallowRef, watch, type ComputedRef } from "vue";
import { CHANGES } from "@shared/actionChanges";
import { requestedNames } from "@shared/automaticRequests";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { OpenConversationData } from "@generated/types/chat";
import { useConversationHost } from "../conversationHost";

export interface SentStates<TState, TSent> {
    /** The value of the page that holds the states. */
    value: keyof OpenConversationData;
    event: string;
    keyOf: (state: TState) => string;
    /** What a broadcast holds: whose state it is, and the state, or null for one that has none any more. */
    readSent: (sent: TSent) => { key: string; state: TState | null };
}

/**
 * What the page read, with each state that came in a broadcast since in its place. One that came while the page was
 * reading stays, as that read may be older.
 */
export function useStatesInPlace<TState, TSent>(
    read: () => TState[],
    { value, event, keyOf, readSent }: SentStates<TState, TSent>,
): ComputedRef<TState[]> {
    const { isWindow, nameOf } = useConversationHost();
    const name = nameOf(value);
    const shown = shallowRef(new Map<string, TState | null>());
    let newerKeys = new Set<string>();

    watch(read, () => {
        shown.value = new Map([...shown.value].filter(([key]) => newerKeys.has(key)));
    });

    onScopeDispose(
        http.onRequest((config) => {
            const names = requestedNames(config);

            if (names.includes(name) || (!isWindow && names.includes(CHANGES))) newerKeys = new Set();

            return config;
        }),
    );

    useViewerEvent<TSent>(event, (sent) => {
        const { key, state } = readSent(sent);

        newerKeys.add(key);
        shown.value = new Map(shown.value).set(key, state);
    });

    return computed(() => {
        const states = new Map<string, TState | null>(read().map((state) => [keyOf(state), state]));

        for (const [key, state] of shown.value) states.set(key, state);

        return [...states.values()].filter((state) => state !== null);
    });
}
