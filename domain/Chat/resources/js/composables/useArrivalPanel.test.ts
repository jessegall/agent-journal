// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import { useArrivalPanel } from "./useArrivalPanel";
import type { ChatEntryData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));

const task = { id: "1", panelHref: "/chats/a/tasks/1" } as ChatEntryData;
const message = { id: "2", panelHref: null } as ChatEntryData;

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
