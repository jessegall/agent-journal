import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import type { ConnectionStatus } from "laravel-echo";
import { channelsWaiting, journalEcho } from "@shared/echo";

/**
 * Whether the tab's live connection, the one Inertia's live props listen through, is lost, and a way to ask it to
 * connect again. A connection counts as lost when the browser has no network, when it failed, when it is not connected after it had been, or while a
 * channel waits for its sign-in; the first connecting is not a loss.
 */
export function useLiveConnection() {
    const socketLost = ref(false);
    const networkLost = ref(false);
    const isLost = computed(() => networkLost.value || socketLost.value || channelsWaiting.value > 0);
    let hasConnected = false;
    let stopFollowing: (() => void) | null = null;

    function follow(status: ConnectionStatus): void {
        if (status === "connected") {
            hasConnected = true;
        }

        socketLost.value = status === "failed" || (status !== "connected" && hasConnected);
    }

    function retry(): void {
        journalEcho().connect();
    }

    // The browser knows at once that its network is gone; the socket only finds out when nothing comes back.
    function followNetwork(): void {
        networkLost.value = !window.navigator.onLine;
    }

    onMounted(() => {
        followNetwork();
        window.addEventListener("offline", followNetwork);
        window.addEventListener("online", followNetwork);

        const connector = journalEcho().connector;
        follow(connector.connectionStatus());
        stopFollowing = connector.onConnectionChange(follow);
    });

    onBeforeUnmount(() => {
        window.removeEventListener("offline", followNetwork);
        window.removeEventListener("online", followNetwork);
        stopFollowing?.();
    });

    return { isLost, retry };
}
