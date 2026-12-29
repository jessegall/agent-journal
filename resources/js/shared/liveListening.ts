import { onScopeDispose, watch } from "vue";
import { journalEcho } from "@shared/echo";

/** The start of the name of the channel every live change of the viewer is sent on. */
const VIEWER_CHANNEL = "private-journal.user.";

/** What is used of the viewer's channel. */
type ViewerChannel = {
    subscription?: { subscribed?: boolean };
    subscribed: (then: () => void) => unknown;
    listen: (event: string, then: () => void) => unknown;
    stopListening: (event: string, then: () => void) => unknown;
};

/** The channel of the viewer, once the tab joined it. */
function viewerChannel(): ViewerChannel | undefined {
    const channels = journalEcho().connector.channels as unknown as Record<string, ViewerChannel>;

    return Object.entries(channels).find(([name]) => name.startsWith(VIEWER_CHANNEL))?.[1];
}

/** Calls back once the tab listens for live changes, at once when it does already. */
function whenListening(then: () => void): void {
    const channel = viewerChannel();

    if (!channel || channel.subscription?.subscribed) {
        then();

        return;
    }

    channel.subscribed(then);
}

/** Asks once more for what still shows as loading once the tab listens, as an earlier answer was missed. */
export function useAskOnceListening(isWaiting: () => boolean, ask: () => void): void {
    let hasAsked = false;
    let isGone = false;
    const askWhenStillWaiting = (): void => {
        if (!isGone && isWaiting()) ask();
    };

    watch(
        isWaiting,
        (waiting) => {
            if (!waiting) {
                hasAsked = false;
            } else if (!hasAsked) {
                hasAsked = true;
                // After this task the tab has joined the channel of what it just drew.
                setTimeout(() => whenListening(askWhenStillWaiting));
            }
        },
        { immediate: true },
    );
    onScopeDispose(() => (isGone = true));
}

/**
 * Asks again at each of the events, and once when the tab listens if asked for; gives back what ends that.
 */
export function followAnswer(events: string[], isAskedNow: boolean, ask: () => void): () => void {
    let isOver = false;
    const answer = (): void => {
        if (!isOver) ask();
    };
    const channel = viewerChannel();

    events.forEach((event) => channel?.listen(event, answer));

    if (isAskedNow) whenListening(answer);

    return () => {
        isOver = true;
        events.forEach((event) => channel?.stopListening(event, answer));
    };
}
