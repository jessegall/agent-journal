import { ref, watch, type Ref } from "vue";

const MOMENT_MILLISECONDS = 1400;

/**
 * Which of the shown children started just now, so their start shows once: those that came in while the chat was open
 * and in sight, for as long as their moment lasts. One that joins another during its moment starts with it.
 */
export function useNewStartedAgents(
    ids: () => string[],
    hasArrived: (id: string) => boolean,
): Ref<ReadonlySet<string>> {
    const newIds = ref<ReadonlySet<string>>(new Set());
    const seenAt = new Map<string, number>();

    watch(
        () => ids().join(" "),
        () => {
            const now = Date.now();
            const isInSight = document.visibilityState === "visible";

            for (const id of ids()) {
                if (!seenAt.has(id)) seenAt.set(id, isInSight && hasArrived(id) ? now : 0);
            }

            newIds.value = new Set(ids().filter((id) => now - seenAt.get(id)! < MOMENT_MILLISECONDS));
        },
        { immediate: true },
    );

    return newIds;
}
