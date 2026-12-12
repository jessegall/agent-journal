import Echo from "laravel-echo";
import Pusher from "pusher-js";
import type { AuthorizerCallback } from "pusher-js";
import type { ConnectionStatus } from "laravel-echo";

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
                void signInToChannel(channel.name, socketId).then(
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
    static for(status: number): ChannelSignInRefused {
        return new ChannelSignInRefused(`The channel sign-in was refused with ${status}.`);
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
