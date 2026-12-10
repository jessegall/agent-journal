import { notifyInboxAccessEnded } from "@shared/inboxAccess";
import { notifyRunningCommand } from "@shared/runningCommands";
import { useAppContext } from "@/framework/appContext";
import { onBeforeUnmount, onMounted, readonly, ref, shallowRef, watch } from "vue";
import type { LiveHandlers, UserConnection } from "@/echo";
import { connectUser } from "@/echo";
import { liveTrace } from "./liveTrace";
import { closeProtectedView, purge, recover, revoke, switchViewer } from "./protectedView";
import {
    followNotificationsConnection,
    followNotificationsSignal,
    reconcileNotifications,
    stopFollowingNotifications,
} from "./useNotifications";

/**
 * Where the tab's live connection stands: connecting until the transport and the private channel are both signed in
 * to, subscribed after that, and refused when the channel sign-in failed. Each sign-in to the channel counts one
 * subscription generation.
 */
export type LiveStage = "connecting" | "subscribed" | "refused";

export class LiveConnectionState {
    readonly stage = ref<LiveStage>("connecting");

    readonly generation = ref(0);

    private hasSubscribed = false;

    private isClosedByLoss = false;

    /**
     * The channel is signed in to; whether the page must be read again: on a reconnect, or after a loss that closed
     * the view before the first sign-in finished.
     */
    subscribed(): boolean {
        this.generation.value++;
        this.stage.value = "subscribed";

        const needsRecovery = this.hasSubscribed || this.isClosedByLoss;
        this.hasSubscribed = true;
        this.isClosedByLoss = false;

        return needsRecovery;
    }

    /**
     * The transport went away: protected views hide at once, and show again only after a recovery answers.
     */
    lost(): void {
        this.stage.value = "connecting";
        this.isClosedByLoss = true;
        closeProtectedView();
    }

    refused(): void {
        this.stage.value = "refused";
    }

    restart(): void {
        this.stage.value = "connecting";
    }

    changeViewer(): void {
        this.hasSubscribed = false;
        this.isClosedByLoss = false;
        this.restart();
    }
}

const state = new LiveConnectionState();

export const liveStage = readonly(state.stage);

/**
 * How many times the channel was signed in to; it grows by one at every reconnect.
 */
export const liveGeneration = readonly(state.generation);

/**
 * How the mounted shell opens its connection again; nothing while no shell is mounted.
 */
const reconnect = shallowRef<() => void>(() => undefined);

/**
 * Opens the connection again after its channel sign-in was refused.
 */
export function retryLiveConnection(): void {
    reconnect.value();
}

/**
 * The shell's one connection: opened in the browser for the signed-in user, opened again only for a new user or on
 * Retry, and closed when the user signs out or the shell leaves. What a replaced connection reports later is ignored.
 */
export function useLiveConnection(): void {
    const { viewer } = useAppContext();
    let connection: UserConnection | undefined;

    function handlersFor(isCurrent: () => boolean): LiveHandlers {
        const whileCurrent =
            <Arguments extends unknown[]>(run: (...values: Arguments) => void) =>
            (...values: Arguments) => {
                if (isCurrent()) {
                    run(...values);
                }
            };

        return {
            onProtectedViewInvalidated: whileCurrent(() => {
                revoke();
                recover(window.location.href);
            }),
            onNotificationsChanged: whileCurrent(followNotificationsSignal),
            onInboxAccessEnded: whileCurrent(notifyInboxAccessEnded),
            onRunningCommand: whileCurrent(notifyRunningCommand),
            onSubscribed: whileCurrent(() => {
                const needsRecovery = state.subscribed();
                followNotificationsConnection();

                if (needsRecovery) {
                    recover(window.location.href);
                    reconcileNotifications();
                }
            }),
            onLost: whileCurrent(() => {
                stopFollowingNotifications();
                state.lost();
            }),
            onRefused: whileCurrent(() => {
                stopFollowingNotifications();
                state.refused();
            }),
        };
    }

    function open(userId: string): void {
        state.restart();
        const opened: UserConnection = connectUser(
            userId,
            handlersFor(() => connection === opened),
        );
        connection = opened;
    }

    function follow(userId: string | undefined): void {
        if (connection?.userId === userId) {
            return;
        }

        // Another user, or none: what the previous user's views show and keep is purged, and a new user's page is
        // shown only after a recovery read for that user.
        if (connection !== undefined) {
            purge();
            if (userId === undefined) revoke();
            else switchViewer();
        }

        connection?.leave();
        connection = undefined;
        state.changeViewer();

        if (userId !== undefined) {
            open(userId);
        }
    }

    onMounted(() => {
        window.journalLiveTrace = liveTrace;
        reconnect.value = () => {
            const userId = connection?.userId;
            connection?.leave();
            connection = undefined;

            if (userId !== undefined) {
                open(userId);
            }
        };
        follow(viewer.value.id);
        watch(() => viewer.value.id, follow);
    });
    onBeforeUnmount(() => {
        reconnect.value = () => undefined;
        follow(undefined);
    });
}
