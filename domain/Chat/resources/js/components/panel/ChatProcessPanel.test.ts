// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import { shell } from "@shared/testing/shellTesting";
import { sendProcess } from "@shared/testing/shownProcesses";
import type { ChatProcessData, CommandCardData } from "@generated/types/chat";
import type { RecordReaderData } from "@generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    http: { getClient: () => ({ request: () => new Promise(() => undefined) }) },
    router: { on: () => () => undefined, reload: () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

const { default: ChatProcessPanel } = await import("./ChatProcessPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const running = {
    title: "server",
    command: "npm start",
    output: "listening",
    emptyText: "No output",
    isRunning: true,
    action: null,
    value: { processId: "one" },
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

    it("shows what the process prints while it runs, and all of it once it ended", async () => {
        const shown = panelOf(running);

        expect(shown.get("[data-command-output]").text()).toBe("listening");

        sendProcess("one", { addition: { after: null, text: "listening on 80" } });
        await nextTick();

        expect(shown.get("[data-command-output]").text()).toBe("listening on 80");

        await shown.setProps({ process: processOf({ ...running, output: "done", isRunning: false }) });

        expect(shown.get("[data-command-output]").text()).toBe("done");
    });

    it("says that the output is gone in the place of the terminal", () => {
        const shown = panelOf(null);

        expect(shown.get("[data-process-gone]").text()).toBe("Output no longer kept");
        expect(shown.find("[data-process-output]").exists()).toBe(false);
    });
});
