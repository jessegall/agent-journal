import { http } from "@inertiajs/vue3";
import { onScopeDispose, shallowRef, watch, type ShallowRef } from "vue";
import { CHANGES } from "@shared/actionChanges";
import { requestedNames } from "@shared/automaticRequests";

/**
 * What came in broadcasts since a value of the page was read, and is not in it yet. What is here as the value is asked
 * for again goes once the answer is there; what comes meanwhile stays, as that answer may not know it.
 */
export function useArrivals<Arrival>(name: string, value: () => unknown): ShallowRef<Arrival[]> {
    const arrivals = shallowRef<Arrival[]>([]);
    let known: Arrival[] = [];

    onScopeDispose(
        http.onRequest((config) => {
            const names = requestedNames(config);

            if (names.length === 0 || names.includes(name) || names.includes(CHANGES)) known = arrivals.value;

            return config;
        }),
    );

    watch(value, () => {
        arrivals.value = arrivals.value.filter((arrival) => !known.includes(arrival));
        known = [];
    });

    return arrivals;
}
