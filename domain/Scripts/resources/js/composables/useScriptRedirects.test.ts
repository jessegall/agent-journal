// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

const visit = vi.fn();
const stopListening = vi.fn();
const channels: string[] = [];
let opened: (event: { address: string }) => void = () => undefined;
let viewer = { type: "member", id: "user-1" };

vi.mock("@inertiajs/vue3", () => ({
    router: { visit },
    usePage: () => ({ props: { viewer } }),
}));

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({
        private: (name: string) => {
            channels.push(name);

            return {
                listen: (_event: string, callback: (event: { address: string }) => void) => {
                    opened = callback;
                },
                stopListening,
            };
        },
    }),
}));

const { useScriptRedirects } = await import("./useScriptRedirects");

function mountRedirects() {
    return mount(
        defineComponent({
            setup() {
                useScriptRedirects();

                return () => h("div");
            },
        }),
    );
}

describe("useScriptRedirects", () => {
    it("visits the address a script sends to the user's own channel", () => {
        const view = mountRedirects();

        opened({ address: "/records/record-1" });

        expect(channels).toContain("journal.user.user-1");
        expect(visit).toHaveBeenCalledWith("/records/record-1", expect.anything());

        view.unmount();

        expect(stopListening).toHaveBeenCalled();
    });

    it("listens to nothing while nobody is signed in", () => {
        viewer = { type: "guest", id: "" };
        channels.length = 0;

        mountRedirects().unmount();

        expect(channels).toEqual([]);
    });
});
