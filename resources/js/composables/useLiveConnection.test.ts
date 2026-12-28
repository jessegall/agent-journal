// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import type { ConnectionStatus } from "laravel-echo";

let status: ConnectionStatus = "connecting";
let listener: (status: ConnectionStatus) => void = () => undefined;
const stop = vi.fn();
const connect = vi.fn();

const channelsWaiting = ref(0);

vi.mock("@shared/echo", () => ({
    channelsWaiting,
    reconnect: connect,
    journalEcho: () => ({
        connector: {
            connectionStatus: () => status,
            onConnectionChange: (callback: (status: ConnectionStatus) => void) => {
                listener = callback;

                return stop;
            },
        },
    }),
}));

const { useLiveConnection } = await import("./useLiveConnection");

function mountConnection() {
    let connection!: ReturnType<typeof useLiveConnection>;
    const view = mount(
        defineComponent({
            setup() {
                connection = useLiveConnection();

                return () => h("div");
            },
        }),
    );

    return { connection, view };
}

describe("the live connection", () => {
    it("is not lost while it connects for the first time, and is lost after it was connected", async () => {
        const { connection } = mountConnection();
        expect(connection.isLost.value).toBe(false);

        listener("connected");
        listener("connecting");
        await nextTick();
        expect(connection.isLost.value).toBe(true);

        listener("connected");
        expect(connection.isLost.value).toBe(false);
    });

    it("is lost as soon as the browser has no network, and back with it", () => {
        const { connection } = mountConnection();
        const onLine = vi.spyOn(window.navigator, "onLine", "get");

        listener("connected");
        onLine.mockReturnValue(false);
        window.dispatchEvent(new Event("offline"));

        expect(connection.isLost.value).toBe(true);

        onLine.mockReturnValue(true);
        window.dispatchEvent(new Event("online"));

        expect(connection.isLost.value).toBe(false);
        onLine.mockRestore();
    });

    it("is lost when it failed, asks to connect again on retry and stops following when it unmounts", () => {
        const { connection, view } = mountConnection();

        listener("failed");
        connection.retry();
        view.unmount();

        expect(connection.isLost.value).toBe(true);
        expect(connect).toHaveBeenCalledOnce();
        expect(stop).toHaveBeenCalledOnce();
    });

    it("is lost while a channel waits for its sign-in", () => {
        const { connection } = mountConnection();
        expect(connection.isLost.value).toBe(false);

        channelsWaiting.value = 1;
        expect(connection.isLost.value).toBe(true);

        channelsWaiting.value = 0;
        expect(connection.isLost.value).toBe(false);
    });
});
