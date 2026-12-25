// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatProcessData, CommandCardData } from "@generated/types/chat";
import type { RecordReaderData } from "@generated/types/core";

const poll = { start: vi.fn(), stop: vi.fn() };
const usePoll = vi.fn((..._asked: unknown[]) => poll);

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    usePoll,
    router: { on: () => () => undefined, reload: () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ChatProcessPanel } = await import("./ChatProcessPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const running = {
    title: "server",
    command: "npm start",
    output: "listening",
    emptyText: "No output",
    isRunning: true,
    action: null,
} as unknown as CommandCardData;

function processOf(card: CommandCardData | null): ChatProcessData {
    const reader = {
        title: "server",
        icon: "command",
        facts: [],
        contextMenu: null,
        menu: null,
        badge: null,
        fields: [],
        settings: [],
        pills: [],
        textBlocks: [],
        sections: [],
        factSections: [],
        notices: [],
        hasFoldedBody: false,
        emptyText: "Output no longer kept",
    } as unknown as RecordReaderData;

    return { reader, card };
}

function panelOf(card: CommandCardData | null) {
    return mount(menuHosted(ChatProcessPanel), { props: { process: processOf(card) } });
}

describe("ChatProcessPanel", () => {
    beforeEach(() => vi.clearAllMocks());

    it("reads the process alone again while it runs, and no more once it ended", async () => {
        const shown = panelOf(running);

        expect(shown.get("[data-command-output]").text()).toBe("listening");
        expect(usePoll.mock.calls[0][1]).toMatchObject({ only: ["process"] });
        expect(poll.start).toHaveBeenCalledOnce();
        expect(poll.stop).not.toHaveBeenCalled();

        await shown.setProps({ process: processOf({ ...running, output: "done", isRunning: false }) });

        expect(shown.get("[data-command-output]").text()).toBe("done");
        expect(poll.stop).toHaveBeenCalledOnce();
    });

    it("says that the output is gone in the place of the terminal, and reads nothing again", () => {
        const shown = panelOf(null);

        expect(shown.get("[data-process-gone]").text()).toBe("Output no longer kept");
        expect(shown.find("[data-process-output]").exists()).toBe(false);
        expect(poll.start).not.toHaveBeenCalled();
    });
});
