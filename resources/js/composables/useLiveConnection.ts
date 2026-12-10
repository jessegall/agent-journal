import { onBeforeUnmount, onMounted, ref } from "vue";
import type { ConnectionStatus } from "laravel-echo";
import { journalEcho } from "@/echo";

/**
 * Whether the tab's live connection, the one Inertia's live props listen through, is lost, and a way to ask it to
 * connect again. A connection counts as lost when it failed, or when it is not connected after it had been; the first
 * connecting is not a loss.
 */
export function useLiveConnection() {
    const isLost = ref(false);
    let hasConnected = false;
    let stopFollowing: (() => void) | null = null;

    function follow(status: ConnectionStatus): void {
        if (status === "connected") {
            hasConnected = true;
        }

        isLost.value = status === "failed" || (status !== "connected" && hasConnected);
    }

    function retry(): void {
        journalEcho().connect();
    }

    onMounted(() => {
        const connector = journalEcho().connector;
        follow(connector.connectionStatus());
        stopFollowing = connector.onConnectionChange(follow);
    });

    onBeforeUnmount(() => stopFollowing?.());

    return { isLost, retry };
}
