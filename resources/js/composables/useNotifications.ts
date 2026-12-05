import type { NotificationItem } from "@/generated/types/core";
import type { NotificationPage } from "@/types/generated";
import type { Page } from "@inertiajs/core";
import { router, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import { LEASE_MILLISECONDS, notificationStore } from "./notificationStore";
import type { NotificationStore } from "./notificationStore";
import { notificationVisits } from "./notificationVisits";
import { onPurge } from "./protectedView";

/**
 * How often a visible tab checks whether its snapshot outlived its lease.
 */
const LEASE_CHECK_MILLISECONDS = 1_000;

/**
 * The tab's one notification snapshot, cleared by every protected purge, including sign-out and a change of user.
 */
const store = notificationStore(notificationVisits);
onPurge(store.purge);
router.on("success", (event) => receiveFrom(event.detail.page));

/**
 * Every successful visit brings the viewer's newest notifications; the store keeps the newest it has seen.
 */
function receiveFrom(page: Page): void {
    const notifications = page.props.notifications as NotificationPage | undefined;

    if (notifications !== undefined) {
        store.receive(notifications);
    }
}

/**
 * How the tab follows its notifications: who presents new arrivals, how many components show the snapshot, and the
 * lease timer while the tab is visible.
 */
class NotificationFollowing {
    private users = 0;

    private leaseTimer: ReturnType<typeof setInterval> | undefined;

    private presentArrivals: (arrivals: NotificationItem[]) => void = () => undefined;

    /**
     * A tab shown again checks its lease before it paints anything; what changed meanwhile arrived as live changes, and
     * a reconnect reads it again.
     */
    private readonly followVisibility = (): void => {
        if (document.visibilityState !== "visible") {
            this.stopTimers();

            return;
        }

        this.snapshot.checkLease();
        this.startTimers();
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
     * A component starts showing the snapshot: the first one reads it and starts following the tab's visibility.
     */
    join(): void {
        this.users++;

        if (this.users > 1) {
            return;
        }

        document.addEventListener("visibilitychange", this.followVisibility);
        this.followVisibility();
        this.takeShownPage();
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
        this.stopTimers();
    }

    /**
     * The page on screen already came with the notifications; only a page without them reads them.
     */
    private takeShownPage(): void {
        const notifications = usePage().props.notifications as NotificationPage | undefined;

        if (notifications === undefined) {
            void this.snapshot.refresh();

            return;
        }

        this.snapshot.receive(notifications);
    }

    private stopTimers(): void {
        clearInterval(this.leaseTimer);
        this.leaseTimer = undefined;
    }

    private startTimers(): void {
        this.stopTimers();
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
 * The tab's connection is signed in, so the snapshot follows live changes again; the first read is the bell's own.
 */
export function followNotificationsConnection(): void {
    store.followConnection();
}

/**
 * After a reconnect the tab takes a fresh snapshot silently: what it missed is counted, never presented.
 */
export function reconcileNotifications(): void {
    void store.refresh();
}

export function stopFollowingNotifications(): void {
    store.loseConnection();
}

/**
 * The shell's notification snapshot: read on mount, on live changes and after a reconnect. Every component that mounts it shares the one store.
 */
export function useNotifications(): NotificationStore {
    onMounted(() => following.join());
    onBeforeUnmount(() => following.leave());

    return store;
}
