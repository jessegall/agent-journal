import type { NotificationItem } from "@/generated/types/core";
import { onBeforeUnmount, onMounted } from "vue";
import { LEASE_MILLISECONDS, notificationStore } from "./notificationStore";
import type { NotificationStore } from "./notificationStore";
import { notificationVisits } from "./notificationVisits";
import { onPurge } from "./protectedView";

/**
 * How often a visible tab reads its snapshot again, even while the live connection is healthy.
 */
const REFRESH_MILLISECONDS = LEASE_MILLISECONDS;

/**
 * How often a visible tab checks whether its snapshot outlived its lease.
 */
const LEASE_CHECK_MILLISECONDS = 1_000;

/**
 * The tab's one notification snapshot, cleared by every protected purge, including sign-out and a change of user.
 */
const store = notificationStore(notificationVisits);
onPurge(store.purge);

/**
 * How the tab follows its notifications: who presents new arrivals, how many components show the snapshot, and the
 * timers that read it again while the tab is visible. A hidden tab runs no timer.
 */
class NotificationFollowing {
    private users = 0;

    private refreshTimer: ReturnType<typeof setInterval> | undefined;

    private leaseTimer: ReturnType<typeof setInterval> | undefined;

    private presentArrivals: (arrivals: NotificationItem[]) => void = () => undefined;

    /**
     * A tab shown again checks its lease before it paints anything, then reads again.
     */
    private readonly followVisibility = (): void => {
        if (document.visibilityState !== "visible") {
            this.stopTimers();

            return;
        }

        this.snapshot.checkLease();
        this.startTimers();
        void this.snapshot.refresh();
    };

    private readonly refreshOnFocus = (): void => {
        void this.snapshot.refresh();
    };

    constructor(private readonly snapshot: NotificationStore) {}

    presentWith(present: (arrivals: NotificationItem[]) => void): void {
        this.presentArrivals = present;
    }

    /**
     * Every tab catches up, and the new arrivals go to the presenter, which decides whether this tab announces them.
     */
    catchUp(): void {
        void this.snapshot.catchUp().then((arrivals) => this.presentArrivals(arrivals));
    }

    /**
     * A component starts showing the snapshot: the first one starts following the tab's visibility and focus.
     */
    join(): void {
        this.users++;

        if (this.users > 1) {
            return;
        }

        document.addEventListener("visibilitychange", this.followVisibility);
        window.addEventListener("focus", this.refreshOnFocus);
        this.followVisibility();
    }

    /**
     * A component stops showing the snapshot: the last one stops every listener and timer.
     */
    leave(): void {
        this.users--;

        if (this.users > 0) {
            return;
        }

        document.removeEventListener("visibilitychange", this.followVisibility);
        window.removeEventListener("focus", this.refreshOnFocus);
        this.stopTimers();
    }

    private stopTimers(): void {
        clearInterval(this.refreshTimer);
        clearInterval(this.leaseTimer);
        this.refreshTimer = undefined;
        this.leaseTimer = undefined;
    }

    private startTimers(): void {
        this.stopTimers();
        this.refreshTimer = setInterval(() => void this.snapshot.refresh(), REFRESH_MILLISECONDS);
        this.leaseTimer = setInterval(this.snapshot.checkLease, LEASE_CHECK_MILLISECONDS);
    }
}

const following = new NotificationFollowing(store);

/**
 * Hands the new arrivals of a live change to whoever presents them; the shell's toasts register here.
 */
export function onNotificationArrivals(present: (arrivals: NotificationItem[]) => void): void {
    following.presentWith(present);
}

/**
 * A live signal reported that the notifications changed.
 */
export function followNotificationsSignal(): void {
    following.catchUp();
}

/**
 * After a reconnect the tab takes a fresh snapshot silently: what it missed is counted, never presented.
 */
export function reconcileNotifications(): void {
    void store.refresh();
}

/**
 * The shell's notification snapshot: read on mount, on focus, when the tab is shown again and every thirty seconds
 * while it is visible. Every component that mounts it shares the one store.
 */
export function useNotifications(): NotificationStore {
    onMounted(() => following.join());
    onBeforeUnmount(() => following.leave());

    return store;
}
