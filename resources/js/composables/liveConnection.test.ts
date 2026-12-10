// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";
import type { LiveHandlers } from "@/echo";

const opened: Array<{ userId: string; handlers: LiveHandlers; leave: ReturnType<typeof vi.fn> }> = [];
const page = reactive({
    props: {
        viewer: { type: "owner", id: "user-1", canShare: true } as { type: string; id?: string; canShare: boolean },
    },
});

vi.mock("@/echo", () => ({
    connectUser: (userId: string, handlers: LiveHandlers) => {
        const connection = { userId, handlers, leave: vi.fn() };
        opened.push(connection);

        return connection;
    },
}));
vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router: { on: vi.fn(), reload: vi.fn() } }));
vi.mock("./protectedView", () => ({
    closeProtectedView: vi.fn(),
    purge: vi.fn(),
    recover: vi.fn(),
    revoke: vi.fn(),
    switchViewer: vi.fn(),
}));
vi.mock("./useNotifications", () => ({
    followNotificationsConnection: vi.fn(),
    followNotificationsSignal: vi.fn(),
    reconcileNotifications: vi.fn(),
    stopFollowingNotifications: vi.fn(),
}));

const { liveStage, retryLiveConnection, useLiveConnection } = await import("./useLiveConnection");
const { router } = await import("@inertiajs/vue3");
const { closeProtectedView, purge, recover, revoke, switchViewer } = await import("./protectedView");
const { followNotificationsConnection, reconcileNotifications } = await import("./useNotifications");

function mountShell() {
    return mount(
        defineComponent({
            setup: () => {
                useLiveConnection();
                return () => h("div");
            },
        }),
    );
}

describe("useLiveConnection", () => {
    beforeEach(() => {
        opened.length = 0;
        page.props.viewer = { type: "owner", id: "user-1", canShare: true };
        vi.clearAllMocks();
    });

    it("reads nothing of its own when the channel is first signed in to", () => {
        const shell = mountShell();

        opened[0].handlers.onSubscribed();

        expect(recover).not.toHaveBeenCalled();
        expect(followNotificationsConnection).toHaveBeenCalledOnce();
        expect(reconcileNotifications).not.toHaveBeenCalled();
        expect(liveStage.value).toBe("subscribed");
        shell.unmount();
    });

    it("hides protected views on loss and recovers the page in a full authorized visit on reconnect", () => {
        const shell = mountShell();
        opened[0].handlers.onSubscribed();

        opened[0].handlers.onLost();
        expect(closeProtectedView).toHaveBeenCalledOnce();
        expect(liveStage.value).toBe("connecting");
        opened[0].handlers.onSubscribed();

        expect(recover).toHaveBeenCalledExactlyOnceWith(window.location.href);
        expect(router.reload).not.toHaveBeenCalled();
        expect(reconcileNotifications).toHaveBeenCalledOnce();
        shell.unmount();
    });

    it("recovers the page when the connection was lost before its first sign-in finished", () => {
        const shell = mountShell();

        opened[0].handlers.onLost();
        expect(closeProtectedView).toHaveBeenCalledOnce();
        opened[0].handlers.onSubscribed();

        expect(recover).toHaveBeenCalledExactlyOnceWith(window.location.href);
        expect(reconcileNotifications).toHaveBeenCalledOnce();
        shell.unmount();
    });

    it("shows a refused channel sign-in and opens the connection again on Retry", () => {
        const shell = mountShell();

        opened[0].handlers.onRefused();
        expect(liveStage.value).toBe("refused");
        retryLiveConnection();

        expect(opened[0].leave).toHaveBeenCalledOnce();
        expect(opened).toHaveLength(2);
        expect(liveStage.value).toBe("connecting");
        shell.unmount();
    });

    it("drops the old connection on a user change and ignores what it reports later", async () => {
        const shell = mountShell();

        page.props.viewer = { type: "owner", id: "user-2", canShare: true };
        await Promise.resolve();
        opened[0].handlers.onProtectedViewInvalidated();
        opened[0].handlers.onSubscribed();

        expect(opened[0].leave).toHaveBeenCalledOnce();
        expect(purge).toHaveBeenCalledOnce();
        expect(switchViewer).toHaveBeenCalledOnce();
        expect(opened[1].userId).toBe("user-2");
        expect(recover).not.toHaveBeenCalled();
        shell.unmount();
    });

    it("revokes what was kept and recovers the page in a full authorized visit on an invalidation", () => {
        const shell = mountShell();

        opened[0].handlers.onProtectedViewInvalidated();

        expect(revoke).toHaveBeenCalledOnce();
        expect(recover).toHaveBeenCalledExactlyOnceWith(window.location.href);
        shell.unmount();
    });
});
