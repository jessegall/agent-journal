// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";
import type { PagePanelData } from "@/generated/types/core";
import { returnFrom } from "./panelReturns";
import type { PanelVisitState } from "./usePanelVisit";

type Told = { detail: Record<string, unknown>; defaultPrevented: boolean };

const listeners: Record<string, (event: Told) => unknown> = {};
const page = reactive({ props: {}, url: "/pages/1" });
const router = {
    visit: vi.fn(),
    cancelAll: vi.fn(),
    on: (name: string, listener: (event: Told) => unknown) => {
        listeners[name] = listener;

        return () => undefined;
    },
};

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router }));

const { usePanelVisit } = await import("./usePanelVisit");

const closed: PagePanelData = {
    key: "page",
    label: "Beside the page",
    tabs: [
        { key: "first", label: "First", icon: "activity", href: "/pages/1/first" },
        { key: "second", label: "Second", icon: "file", href: "/pages/1/second" },
    ],
    backLabel: "Back",
    closeLabel: "Close",
    widthLabel: "Resize",
    closeHref: "/pages/1",
    menu: null,
};

function mounted(panel: PagePanelData, otherPages: string[] = []): PanelVisitState {
    let state!: PanelVisitState;

    mount(
        defineComponent({
            setup() {
                state = usePanelVisit(
                    () => panel,
                    () => [],
                    () => otherPages,
                );

                return () => h("div");
            },
        }),
    );

    return state;
}

async function ask(path: string, given: object = {}, defaultPrevented = false) {
    const visit = {
        id: path,
        url: new URL(path, window.location.origin),
        method: "get",
        only: [],
        except: [],
        reset: [],
        prefetch: false,
        async: false,
        preserveState: false,
        preserveScroll: false,
        ...given,
    };

    listeners.before!({ detail: { visit }, defaultPrevented });
    await nextTick();

    return visit;
}

describe("usePanelVisit", () => {
    beforeEach(() => {
        page.url = "/pages/1";
        sessionStorage.clear();
        router.visit.mockClear();
        router.cancelAll.mockClear();
    });

    it("opens the panel on the tab the moment it is asked for, and keeps the page as it stands", async () => {
        const state = mounted(closed);
        const visit = await ask("/pages/1/first");

        expect(state.shownPanel.value).toMatchObject({ openKey: "first", heading: "First" });
        expect(state.isLoading.value).toBe(true);
        expect([visit.preserveState, visit.preserveScroll]).toEqual([true, true]);

        listeners.navigate!({ detail: {}, defaultPrevented: false });

        expect(state.isLoading.value).toBe(false);
    });

    it("opens under its tab for a record of the tab, and without a name for a page that is no tab", async () => {
        const state = mounted(closed);

        await ask("/pages/1/second/7");
        expect(state.shownPanel.value.openKey).toBe("second");

        await ask("/pages/1/third");
        expect(state.shownPanel.value).toMatchObject({ openKey: "", heading: "" });
    });

    it("closes at once", async () => {
        page.url = "/pages/1/first";
        const state = mounted({ ...closed, openKey: "first" });

        await ask("/pages/1");

        expect(state.shownPanel.value.openKey).toBeUndefined();
        expect(state.isLoading.value).toBe(false);
    });

    it("leaves another page, a prefetch, a reload and a visit that was stopped alone", async () => {
        const state = mounted(closed);
        const other = await ask("/pages/2/first");

        await ask("/pages/1/first", { prefetch: true });
        await ask("/pages/1/first", { only: ["items"] });
        await ask("/pages/1/first", {}, true);

        expect(state.shownPanel.value.openKey).toBeUndefined();
        expect(other.preserveState).toBe(false);
    });

    it("stays closed on the way to another page of the menu that stands below its own address", async () => {
        const state = mounted(closed, ["/pages/1", "/pages/1/settings"]);
        const visit = await ask("/pages/1/settings");

        expect(state.shownPanel.value.openKey).toBeUndefined();
        expect(visit.preserveState).toBe(false);

        await ask("/pages/1/first");

        expect(state.shownPanel.value.openKey).toBe("first");
    });

    it("tells a failure in the panel and tries again, but waits while an update holds the server", async () => {
        const state = mounted(closed);

        await ask("/pages/1/first");

        listeners.httpException!({ detail: { response: { status: 503 } }, defaultPrevented: false });
        listeners.finish!({ detail: { visit: { id: "/pages/1/first" } }, defaultPrevented: false });
        expect([state.isLoading.value, state.hasFailed.value]).toEqual([true, false]);

        const shown = listeners.httpException!({ detail: { response: { status: 500 } }, defaultPrevented: false });
        expect([shown, state.hasFailed.value]).toEqual([false, true]);

        state.tryAgain();
        expect(router.visit.mock.calls[0][0]).toContain("/pages/1/first");
    });

    it("keeps the open record while another page of it comes, and lets it go for another record", async () => {
        page.url = "/pages/1/second/7/chat";
        const open = {
            ...closed,
            openKey: "second",
            heading: "Seven",
            backHref: "/pages/1/second",
            recordHref: "/pages/1/second/7",
        };
        const state = mounted(open);

        await ask("/pages/1/second/7/files");

        expect(state.shownPanel.value).toEqual(open);
        expect(state.isLoading.value).toBe(false);
        expect(state.recordPageVisit.value).toEqual({ path: "/pages/1/second/7/files", hasFailed: false });

        listeners.httpException!({ detail: { response: { status: 500 } }, defaultPrevented: false });
        expect(state.recordPageVisit.value?.hasFailed).toBe(true);

        await ask("/pages/1/second/70/files");

        expect(state.recordPageVisit.value).toBeNull();
        expect(state.isLoading.value).toBe(true);
        expect(state.shownPanel.value.backHref).toBeUndefined();
    });

    it("keeps the panel as it stands on the way to another part of its open page", async () => {
        page.url = "/pages/1/first";
        const open = { ...closed, openKey: "first", heading: "First", hasCustomHeader: true };
        const state = mounted(open);

        const visit = await ask("/pages/1/first?page=words");

        expect([visit.preserveState, visit.preserveScroll]).toEqual([true, true]);
        expect(state.shownPanel.value).toEqual(open);
        expect(state.isLoading.value).toBe(false);
    });

    it("leaves a panel that did not come yet without a visit", async () => {
        const state = mounted(closed);

        await ask("/pages/1/first");
        state.close();

        expect(router.cancelAll).toHaveBeenCalledOnce();
        expect(router.visit).not.toHaveBeenCalled();
        expect(state.shownPanel.value.openKey).toBeUndefined();
    });

    it("keeps where a page of the panel was opened from, and never leads back in a circle", async () => {
        mounted(closed);
        await ask("/pages/1/second/4");

        expect(returnFrom("/pages/1/second/4")).toBe("/pages/1");

        page.url = "/pages/1/first?sort=new";
        await ask("/pages/1/second/5");

        expect(returnFrom("/pages/1/second/5")).toBe("/pages/1/first?sort=new");

        page.url = "/pages/1/second/5";
        await ask("/pages/1/first/2");
        page.url = "/pages/1/first/2";
        await ask("/pages/1/second/5");

        expect(returnFrom("/pages/1/first/2")).toBe("/pages/1/second/5");
        expect(returnFrom("/pages/1/second/5")).toBe("/pages/1/first?sort=new");
    });
});
