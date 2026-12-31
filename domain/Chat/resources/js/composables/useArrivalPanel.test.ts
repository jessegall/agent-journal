// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import { useArrivalPanel } from "./useArrivalPanel";
import { useFullScreen } from "@shared/fullScreen";
import type { PagePanelData } from "@generated/types/core";
import type { ChatEntry } from "../chatEntries";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));

const task = { id: "1", type: "card", panelHref: "/chats/a/tasks/1" } as ChatEntry;
const message = { id: "2", type: "message" } as ChatEntry;

function chatWith(chat: string, openKey?: string, isWide = true) {
    vi.stubGlobal("matchMedia", () => ({ matches: isWide, addEventListener: vi.fn(), removeEventListener: vi.fn() }));

    const open = ref(openKey);
    let panel!: ReturnType<typeof useArrivalPanel>;

    mount(
        defineComponent(() => {
            panel = useArrivalPanel(
                () => chat,
                () => ({ openKey: open.value }) as PagePanelData,
            );

            return () => h("div");
        }),
    );

    return { open, ...panel };
}

describe("useArrivalPanel", () => {
    beforeEach(() => visit.mockClear());

    it("opens a closed panel on what was just made", () => {
        chatWith("a").openArrival([task, message]);

        expect(visit).toHaveBeenCalledWith("/chats/a/tasks/1", expect.objectContaining({ preserveState: true }));
    });

    it("leaves an open panel, a phone and a plain message alone", () => {
        chatWith("b", "documents").openArrival([task]);
        chatWith("b", undefined, false).openArrival([task]);
        chatWith("b").openArrival([message]);

        expect(visit).not.toHaveBeenCalled();
    });

    it("opens nothing in full screen", () => {
        const { enterFullScreen, leaveFullScreen } = useFullScreen();

        enterFullScreen();
        chatWith("d").openArrival([task]);
        leaveFullScreen();

        expect(visit).not.toHaveBeenCalled();
    });

    it("stays closed once the viewer closed it, until they write again", async () => {
        const { open, openArrival, allowOpening } = chatWith("c", "tasks");

        open.value = undefined;
        await nextTick();
        openArrival([task]);

        expect(visit).not.toHaveBeenCalled();

        allowOpening();
        openArrival([task]);

        expect(visit).toHaveBeenCalledOnce();
    });
});
