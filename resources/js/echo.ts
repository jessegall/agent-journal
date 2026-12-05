import Echo from "laravel-echo";
import Pusher from "pusher-js";
import type { AuthorizerCallback } from "pusher-js";
import type { RunningCommandData } from "@generated/types/core";
import { traceLive } from "@/composables/liveTrace";

/**
 * The one websocket connection of the browser tab, to Reverb, for one signed-in user at a time. It is opened by the
 * app shell and never on the server render.
 */
export type UserConnection = {
    userId: string;
    leave: () => void;
};

/**
 * What the connection notifies its owner: a protected view to clear, notifications to read again, a chat whose access
 * ended, an agent's new chat line, the private channel signed in to (first and after every reconnect, when changes may have been missed), the
 * transport lost, and a refused sign-in. Page changes reach the live props through Inertia's own Echo transport.
 */
export type LiveHandlers = {
    onProtectedViewInvalidated: () => void;
    onNotificationsChanged: () => void;
    onChatAccessEnded: (inboxId: string) => void;
    onRunningCommand: (command: RunningCommandData) => void;
    onSubscribed: () => void;
    onLost: () => void;
    onRefused: () => void;
};

/**
 * The tab's one Echo connection to Reverb, made when it is first asked for, and the viewer's channel while a user is
 * signed in: Inertia's live props and the shell's own listeners share them. Signing out forgets both.
 */
class TabConnection {
    private echo: Echo<"reverb"> | null = null;

    private channelName: string | null = null;

    shared(): Echo<"reverb"> {
        this.echo ??= newEcho();

        return this.echo;
    }

    follow(channelName: string): void {
        this.channelName = channelName;
    }

    /**
     * Listens for one event on the viewer's channel until the returned stop is called; nothing while no one is signed in.
     */
    listen(event: string, handler: (payload: unknown) => void): () => void {
        if (this.channelName === null) {
            return () => undefined;
        }

        const channel = this.shared().private(this.channelName);
        channel.listen(`.${event}`, handler);

        return () => channel.stopListening(`.${event}`, handler);
    }

    forget(): void {
        if (this.channelName !== null) {
            this.echo?.leave(this.channelName);
        }

        this.echo?.disconnect();
        this.echo = null;
        this.channelName = null;
    }
}

const tab = new TabConnection();

export function journalEcho(): Echo<"reverb"> {
    return tab.shared();
}

function newEcho(): Echo<"reverb"> {
    const isSecure = window.location.protocol === "https:";
    const port = Number(window.location.port) || (isSecure ? 443 : 80);

    return new Echo({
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
}

/**
 * Listens for one event on the viewer's own channel until the returned stop is called.
 */
export function listenOnUserChannel(event: string, handler: (payload: unknown) => void): () => void {
    return tab.listen(event, handler);
}

/**
 * Opens the connection for a user and listens on their private channel. Inertia's live props listen on the same
 * channel through the same connection; the shell's own live props keep it joined on every page.
 */
export function connectUser(userId: string, handlers: LiveHandlers): UserConnection {
    const echo = journalEcho();
    const channelName = `journal.user.${userId}`;
    tab.follow(channelName);
    let isConnected = false;
    const channel = echo.private(channelName);

    channel
        .subscribed(() => {
            traceLive("subscription authorized");
            handlers.onSubscribed();
        })
        .error(() => {
            traceLive("subscription refused");
            handlers.onRefused();
        })
        // A chat the user left, was removed from or saw closed is cleared at once; its live props read again.
        .listen(".inbox.access-ended", (notice: { inboxId: string }) => {
            traceLive("chat access ended");
            handlers.onChatAccessEnded(notice.inboxId);
        })
        .listen(".agent.running-command", handlers.onRunningCommand)
        .listen(".view.protected-invalidated", handlers.onProtectedViewInvalidated)
        .listen(".notifications.changed", handlers.onNotificationsChanged);
    echo.connector.pusher.connection.bind("state_change", (states: { current: string }) => {
        if (states.current === "connected") {
            isConnected = true;
            traceLive("transport connected");

            return;
        }

        if (isConnected) {
            isConnected = false;
            traceLive("transport lost");
            handlers.onLost();
        }
    });

    return {
        userId,
        leave: () => tab.forget(),
    };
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
