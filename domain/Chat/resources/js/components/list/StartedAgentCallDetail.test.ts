// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatTerminalLineData, StartedAgentCallData } from "@generated/types/chat";

interface Reload {
    data: { call: string };
    onSuccess: (page: { props: { childCalls: StartedAgentCallData[] } }) => void;
    onFinish: () => void;
}

const { reload } = vi.hoisted(() => ({ reload: vi.fn<(options: Reload) => void>() }));

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload, on: () => () => undefined },
}));

const { default: StartedAgentCallDetail } = await import("./StartedAgentCallDetail.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const CALL: StartedAgentCallData = {
    key: "c1",
    input: '{"task":"T-1"}',
    output: '{"title":"Read the routes"}',
    command: null,
    refusal: null,
};

const COMMAND: ChatTerminalLineData = {
    key: "c1",
    prompt: "$",
    text: "ls",
    output: null,
    refusal: null,
    contextMenu: null,
    isOutputLeftOut: false,
    processLabel: null,
};

async function opened(calls: StartedAgentCallData[]) {
    const view = mount(menuHosted(StartedAgentCallDetail), { props: { callKey: "c1" } });
    const options = reload.mock.lastCall![0];

    options.onSuccess({ props: { childCalls: calls } });
    options.onFinish();
    await flushPromises();

    return view;
}

describe("StartedAgentCallDetail", () => {
    beforeEach(() => reload.mockReset());

    it("shows what the tool was given and what it answered", async () => {
        const view = await opened([CALL]);

        expect(reload.mock.lastCall![0].data).toEqual({ call: "c1" });
        expect(view.text()).toContain("T-1");
        expect(view.text()).toContain("Read the routes");
    });

    it("shows the whole command with what it printed, and closes when that is pressed", async () => {
        const command = { ...COMMAND, text: "ls -la src", output: "A.php" };
        const view = await opened([{ ...CALL, input: "{}", output: null, command }]);

        expect(view.get("[data-chat-terminal-text]").text()).toBe("ls -la src");
        expect(view.get("[data-chat-terminal-output]").text()).toBe("A.php");

        await view.get("[data-chat-terminal-line] button").trigger("click");

        expect(view.findComponent(StartedAgentCallDetail).emitted("close")).toHaveLength(1);
    });

    it("shows why a tool was refused, and that it answered nothing", async () => {
        const view = await opened([{ ...CALL, output: null, refusal: "Not now." }]);

        expect(view.get("[data-started-agent-call-refusal]").text()).toBe("Not now.");
        expect(view.find("[data-started-agent-call-no-output]").exists()).toBe(true);
    });

    it("offers to read it again when that failed", async () => {
        const view = await opened([]);

        await view.get("button").trigger("click");

        expect(reload).toHaveBeenCalledTimes(2);
    });

    it("empties when another line opens and drops an answer that comes after that", async () => {
        const view = await opened([CALL]);
        const first = reload.mock.lastCall![0];

        await view.setProps({ callKey: "c2" });

        expect(view.text()).not.toContain("Read the routes");

        const second = reload.mock.lastCall![0];

        first.onSuccess({ props: { childCalls: [CALL] } });
        first.onFinish();
        second.onSuccess({ props: { childCalls: [{ ...CALL, key: "c2", output: '{"title":"Second"}' }] } });
        second.onFinish();
        await flushPromises();

        expect(second.data).toEqual({ call: "c2" });
        expect(view.text()).not.toContain("Read the routes");
        expect(view.text()).toContain("Second");
    });
});
