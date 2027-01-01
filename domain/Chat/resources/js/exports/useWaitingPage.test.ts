// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, ref } from "vue";
import { useWaitingPage, type WaitingPage } from "./useWaitingPage";

const posted = vi.hoisted((): unknown[] => []);
const visited = vi.hoisted((): string[] => []);
const heard = vi.hoisted((): { listener: (payload: unknown) => void } => ({ listener: () => {} }));

vi.mock("@inertiajs/vue3", () => ({
    router: { visit: (href: string) => visited.push(href) },
    useHttp: (data: Record<string, unknown>) => {
        const values: Record<string, unknown> = { ...data };

        return Object.assign(values, { post: (): number => posted.push([values.project, values.until]) });
    },
}));

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        heard.listener = listener;
    },
}));

const left: string[] = [];

function pageThatWaits(initial: WaitingPage | null) {
    const page = ref(initial);
    const host = defineComponent({
        setup() {
            useWaitingPage(() => page.value);

            return () => null;
        },
    });

    return { page, wrapper: mount(host) };
}

describe("useWaitingPage", () => {
    beforeEach(() => {
        posted.length = 0;
        visited.length = 0;
        left.length = 0;
        navigator.sendBeacon = (_url, body) =>
            left.push(body instanceof FormData ? String(body.get("project")) : "") > 0;
    });

    it("says it waits as its command shows, and that it is gone once left", () => {
        const { wrapper } = pageThatWaits({ project: "atlas", until: null });

        expect(posted).toEqual([["atlas", null]]);

        wrapper.unmount();

        expect(left).toEqual(["atlas"]);
    });

    it("says it is gone when the tab closes, once", () => {
        const { wrapper } = pageThatWaits({ project: "atlas", until: null });

        window.dispatchEvent(new Event("pagehide"));
        wrapper.unmount();

        expect(left).toEqual(["atlas"]);
    });

    it("goes to the chat of the project it waits for, and no other", () => {
        pageThatWaits({ project: "atlas", until: null });

        heard.listener({ project: "other", href: "/chats/1" });
        heard.listener({ project: "atlas", href: "/chats/2" });

        expect(visited).toEqual(["/chats/2"]);
    });

    it("says nothing while it shows no command", () => {
        pageThatWaits(null).wrapper.unmount();

        expect(posted).toEqual([]);
        expect(left).toEqual([]);
    });
});
