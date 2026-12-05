import type { LiveChannel, LiveEventHandler, LiveTransport } from "@inertiajs/core";
import type { UserConnection } from "@/echo";
import { traceLive } from "@/composables/liveTrace";

const AGENT_ACTIVITY_EVENT = "agent.activity-changed";
const ACTIVITY_REFRESH_INTERVAL_MS = 500;

/**
 * A listener that names no channel listens on the viewer's own channel, whichever it is.
 */
function isUserChannel(channel: LiveChannel | null, viewer: UserConnection): boolean {
    return channel === null || (channel.type === "private" && channel.name === viewer.channelName());
}

/**
 * A listener a live prop asked for: its event on its channel, bound while the tab's connection is that channel's.
 */
class WantedListener {
    private stop: (() => void) | null = null;

    constructor(
        private readonly channel: LiveChannel | null,
        private readonly event: string,
        private readonly handler: LiveEventHandler,
    ) {}

    bindTo(viewer: UserConnection | null): void {
        if (viewer === null || this.stop !== null || !isUserChannel(this.channel, viewer)) {
            return;
        }

        // A leading dot, as broadcastAs names need; only the listener is removed later, the channel is never left.
        this.stop =
            this.event === AGENT_ACTIVITY_EVENT
                ? listenForAgentActivity(viewer, this.handler)
                : viewer.listen(`.${this.event}`, this.handler);
    }

    unbind(): void {
        this.stop?.();
        this.stop = null;
    }
}

const wanted = new Set<WantedListener>();
const statusListeners = new Set<(connected: boolean) => void>();

function listenForAgentActivity(viewer: UserConnection, handler: LiveEventHandler): () => void {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let latest: unknown;

    const stop = viewer.listen(`.${AGENT_ACTIVITY_EVENT}`, (payload) => {
        latest = payload;
        timer ??= setTimeout(() => {
            timer = undefined;
            handler(latest);
        }, ACTIVITY_REFRESH_INTERVAL_MS);
    });

    return () => {
        clearTimeout(timer);
        stop();
    };
}

function report(connected: boolean): void {
    statusListeners.forEach((callback) => callback(connected));
}

/**
 * The tab's one connection and the stop of its status reports: attaching another moves every wanted listener over.
 */
class LiveAttachment {
    private attached: UserConnection | null = null;

    private stopStatus: (() => void) | null = null;

    get connection(): UserConnection | null {
        return this.attached;
    }

    attach(next: UserConnection | null): void {
        wanted.forEach((listener) => listener.unbind());
        this.stopStatus?.();
        this.stopStatus = null;
        this.attached = next;
        report(false);

        if (next === null) {
            return;
        }

        this.stopStatus = next.onStatus(report);
        wanted.forEach((listener) => listener.bindTo(next));
    }
}

const attachment = new LiveAttachment();

/**
 * A channel that is not the viewer's own private channel is never listened on; the refusal is traced, never thrown,
 * because it runs during a page swap.
 */
function refuseForeignChannel(): () => void {
    traceLive("foreign channel refused");

    return () => undefined;
}

/**
 * Inertia's live transport over the tab's one connection: each live prop listens on the viewer's own channel, and
 * the listeners it wants are kept and bound again whenever the shell attaches a connection.
 */
export const liveTransport: LiveTransport = {
    subscribe(channel, event, handler) {
        const viewer = attachment.connection;

        if (channel.type !== "private" || (viewer !== null && !isUserChannel(channel, viewer))) {
            return refuseForeignChannel();
        }

        const listener = new WantedListener(channel, event, handler);
        wanted.add(listener);
        listener.bindTo(viewer);

        return () => {
            listener.unbind();
            wanted.delete(listener);
        };
    },
    socketId: () => attachment.connection?.socketId() ?? null,
    onStatusChange(callback) {
        statusListeners.add(callback);

        return () => statusListeners.delete(callback);
    },
};

/**
 * Hands the transport the tab's connection, or none after sign-out: every wanted listener leaves the old one, binds
 * to the new one when it is that listener's channel, and the status reads lost until the new channel is signed in to.
 */
export function attachLiveConnection(next: UserConnection | null): void {
    attachment.attach(next);
}

/**
 * Listens for one event on the viewer's own channel, bound again whenever the shell attaches a connection, until the
 * returned stop is called.
 */
export function listenOnUserChannel(event: string, handler: LiveEventHandler): () => void {
    const listener = new WantedListener(null, event, handler);
    wanted.add(listener);
    listener.bindTo(attachment.connection);

    return () => {
        listener.unbind();
        wanted.delete(listener);
    };
}
