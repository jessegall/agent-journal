import Echo from "laravel-echo";
import { reloadAutomatically } from "@shared/automaticRequests";
import Pusher from "pusher-js";
import type { AuthorizerCallback } from "pusher-js";
import type { ConnectionStatus } from "laravel-echo";
import { usePage } from "@inertiajs/vue3";
import { ref } from "vue";
import { translate } from "@shared/translate";

/**
 * The tab's one Echo connection to Reverb, made when it is first asked for: Inertia's live props listen through it.
 */
class TabConnection {
    private echo: Echo<"reverb"> | null = null;

    shared(): Echo<"reverb"> {
        this.echo ??= newEcho();

        return this.echo;
    }
}

const tab = new TabConnection();

export function journalEcho(): Echo<"reverb"> {
    return tab.shared();
}

function newEcho(): Echo<"reverb"> {
    const isSecure = window.location.protocol === "https:";
    const port = Number(window.location.port) || (isSecure ? 443 : 80);

    const echo = new Echo({
        broadcaster: "reverb",
        Pusher,
        key: import.meta.env.VITE_REVERB_APP_KEY,
        // The front door carries the websocket on the page's own address, so no other port is ever published.
        wsHost: window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: isSecure,
        enabledTransports: ["ws", "wss"],
        authorizer: (channel: { name: string }) => ({
            authorize: (socketId: string, callback: AuthorizerCallback) => {
                void signInToChannelWithRetries(channel.name, socketId).then(
                    (data) => callback(null, data),
                    (error: Error) => callback(error, null),
                );
            },
        }),
    });
    reconnectEverySecond(echo);

    return echo;
}

/**
 * The part of an Echo connection that reconnecting needs: its status changes and a way to open it again.
 */
export interface ReconnectingConnection {
    connector: { onConnectionChange: (follow: (status: ConnectionStatus) => void) => unknown };
    connect: () => void;
}

/**
 * Asks a lost connection to open again every second until it holds, instead of waiting out Pusher's longer pauses, so
 * the page is live again as soon as the server is back.
 */
export function reconnectEverySecond(echo: ReconnectingConnection): void {
    let retry: ReturnType<typeof setInterval> | null = null;

    echo.connector.onConnectionChange((status) => {
        if (status === "connected" || status === "connecting") {
            if (retry !== null) clearInterval(retry);
            retry = null;

            return;
        }

        retry ??= setInterval(() => echo.connect(), 1000);
    });
}

/**
 * The journal refused to sign the browser in to a private channel.
 */
class ChannelSignInRefused extends Error {
    private constructor(
        message: string,
        readonly status: number,
    ) {
        super(message);
    }

    static for(status: number): ChannelSignInRefused {
        return new ChannelSignInRefused(translate("core.frontend.echo.the_channel_sign_in", { status }), status);
    }

    /**
     * Whether the refusal is a passing fault of the server, such as a restart, and not an answer that stays.
     */
    isPassing(): boolean {
        return this.status >= 500;
    }
}

/**
 * How many private channels wait for a sign-in that failed for a passing reason: the top bar says the connection is
 * lost while there are any.
 */
export const channelsWaiting = ref(0);

const FIRST_PAUSE_MS = 1000;
const LONGEST_PAUSE_MS = 5000;
const latestSignIn = new Map<string, number>();

/**
 * Signs in to a channel, and after a passing failure (no answer, a 5xx) tries again with growing pauses. A newer
 * sign-in for the same channel, such as after a reconnect, replaces this one. When a sign-in works after failures, the
 * live props of the page are reloaded once, so what was missed shows.
 */
export async function signInToChannelWithRetries(channelName: string, socketId: string): Promise<{ auth: string }> {
    const turn = (latestSignIn.get(channelName) ?? 0) + 1;
    latestSignIn.set(channelName, turn);
    let pause = FIRST_PAUSE_MS;
    let isWaiting = false;

    try {
        for (;;) {
            try {
                const data = await signInToChannel(channelName, socketId);

                if (isWaiting) {
                    queueMicrotask(reloadLiveProps);
                }

                return data;
            } catch (error) {
                const isPassing = !(error instanceof ChannelSignInRefused) || error.isPassing();

                if (!isPassing || latestSignIn.get(channelName) !== turn) {
                    throw error;
                }

                if (!isWaiting) {
                    isWaiting = true;
                    channelsWaiting.value++;
                }

                await new Promise((resolve) => setTimeout(resolve, pause));
                pause = Math.min(pause * 2, LONGEST_PAUSE_MS);
            }
        }
    } finally {
        if (isWaiting) {
            channelsWaiting.value--;
        }
    }
}

/**
 * Reloads the props of the open page that are live, once.
 */
function reloadLiveProps(): void {
    const names = Object.keys(usePage().liveProps ?? {});

    if (names.length > 0) {
        reloadAutomatically({ only: names });
    }
}

/**
 * Asks the server whether this tab may listen on a private channel, with the session's current XSRF token read at
 * that moment, so a sign-in after a reconnect uses a fresh one.
 */
async function signInToChannel(channelName: string, socketId: string): Promise<{ auth: string }> {
    const response = await fetch("/broadcasting/auth", {
        method: "POST",
        credentials: "same-origin",
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-XSRF-TOKEN": xsrfToken(),
        },
        body: JSON.stringify({
            socket_id: socketId,
            channel_name: channelName,
        }),
    });

    if (!response.ok) {
        throw ChannelSignInRefused.for(response.status);
    }

    return (await response.json()) as { auth: string };
}

/**
 * The session's current XSRF token, read from its cookie at the moment of the call.
 */
export function xsrfToken(): string {
    const cookie = document.cookie.split("; ").find((entry) => entry.startsWith("XSRF-TOKEN="));

    return cookie === undefined ? "" : decodeURIComponent(cookie.slice("XSRF-TOKEN=".length));
}
