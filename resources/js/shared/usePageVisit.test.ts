// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Listener = (event: { detail: { visit: { only: string[]; method: string; preserveState: boolean } } }) => void;

const listeners: Record<string, Listener> = {};

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (name: string, listener: Listener) => {
            listeners[name] = listener;

            return () => undefined;
        },
    },
}));

const { usePageVisit } = await import("./usePageVisit");

function mountedVisit() {
    let visit = { value: false };

    mount(
        defineComponent({
            setup() {
                visit = usePageVisit();

                return () => h("div");
            },
        }),
    );

    return visit;
}

describe("usePageVisit", () => {
    it("is under way from the start of a visit to another page until it ends", () => {
        const visit = mountedVisit();

        listeners.start!({ detail: { visit: { only: [], method: "get", preserveState: false } } });
        expect(visit.value).toBe(true);

        listeners.finish!({ detail: { visit: { only: [], method: "get", preserveState: false } } });
        expect(visit.value).toBe(false);
    });

    it("leaves a partial reload of the open page out", () => {
        const visit = mountedVisit();

        listeners.start!({ detail: { visit: { only: ["results"], method: "get", preserveState: false } } });

        expect(visit.value).toBe(false);
    });

    it("leaves a visit that keeps the page's state out, such as switching a panel's tab", () => {
        const visit = mountedVisit();

        listeners.start!({ detail: { visit: { only: [], method: "get", preserveState: true } } });

        expect(visit.value).toBe(false);
    });
});
