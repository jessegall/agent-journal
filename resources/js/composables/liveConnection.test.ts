// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";
import type { LiveHandlers } from "@/echo";

const opened: Array<{ userId: string; handlers: LiveHandlers; leave: ReturnType<typeof vi.fn> }> = [];
const page = reactive({
    deferredProps: { default: ["examples"] } as Record<string, string[]>,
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
vi.mock("./protectedView", () => ({ clearProtectedViews: vi.fn(), purge: vi.fn() }));
vi.mock("./useNotifications", () => ({
    followNotificationsConnection: vi.fn(),
    followNotificationsSignal: vi.fn(),
    reconcileNotifications: vi.fn(),
    stopFollowingNotifications: vi.fn(),
}));

const { liveStage, retryLiveConnection, useLiveConnection } = await import("./useLiveConnection");
const { router } = await import("@inertiajs/vue3");
const { clearProtectedViews, purge } = await import("./protectedView");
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

        expect(router.reload).not.toHaveBeenCalled();
        expect(followNotificationsConnection).toHaveBeenCalledOnce();
        expect(reconcileNotifications).not.toHaveBeenCalled();
        expect(liveStage.value).toBe("subscribed");
        shell.unmount();
    });

    it("clears protected views on loss and reads only the deferred props again on reconnect, leaving live props to Inertia", () => {
        const shell = mountShell();
        opened[0].handlers.onSubscribed();

        opened[0].handlers.onLost();
        expect(clearProtectedViews).toHaveBeenCalledOnce();
        expect(liveStage.value).toBe("connecting");
        opened[0].handlers.onSubscribed();

        expect(router.reload).toHaveBeenCalledExactlyOnceWith({ only: ["examples"] });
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
        expect(opened[1].userId).toBe("user-2");
        expect(router.reload).not.toHaveBeenCalled();
        shell.unmount();
    });

    it("clears protected views and reads every prop it shows again on an invalidation", () => {
        const shell = mountShell();

        opened[0].handlers.onProtectedViewInvalidated();

        expect(clearProtectedViews).toHaveBeenCalledOnce();
        expect(router.reload).toHaveBeenCalledOnce();
        shell.unmount();
    });
});
