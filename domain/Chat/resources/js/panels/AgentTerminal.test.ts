// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";

type Read = { key: string; input: Record<string, string> };
const reads: Read[] = [];
const props = reactive({ chat: 0 });
vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props }) }));

vi.mock("@shared/loaders", () => ({
    load: async (loader: { key: string }, input: Record<string, string>) => {
        reads.push({ key: loader.key, input });

        if (loader.key === "chat.terminal-output") {
            return {
                status: "ok",
                value: {
                    runId: input.runId,
                    blocks: [{ stream: "stdout", lines: ["1", "2"], isLastLineOpen: false }],
                    stream: "stdout",
                    earlier: null,
                    later: null,
                },
            };
        }

        return {
            status: "ok",
            value: {
                agentName: "Builder",
                commands: [
                    { runId: "run-1", line: "seq 2", isRunning: false, exitCode: 0, startedAt: null },
                    { runId: "run-2", line: "npm test", isRunning: false, exitCode: 1, startedAt: null },
                    { runId: "run-3", line: "npm run dev", isRunning: true, exitCode: null, startedAt: null },
                    { runId: "run-4", line: "npm run build", isRunning: true, exitCode: null, startedAt: "2026-12-04T22:00:00Z" },
                ],
            },
        };
    },
    LoaderCancelled: class extends Error {},
    chatAgentTerminal: { key: "chat.agent-terminal", prop: "load_chat_agent_terminal" },
    chatTerminalOutput: { key: "chat.terminal-output", prop: "load_chat_terminal_output" },
}));

const { default: AgentTerminal } = await import("./AgentTerminal.vue");

describe("AgentTerminal", () => {
    beforeEach(() => {
        reads.length = 0;
    });

    it("lists the agent's commands with a $ each, marks a failed one, and opens one to what it printed", async () => {
        const panel = mount(AgentTerminal, { props: { recordKey: "agent-1" } });
        await flushPromises();

        const lines = panel.findAll("[data-terminal-command]");
        expect(lines.map((line) => line.text())).toEqual([
            "$seq 2",
            "$npm testexit 1",
            "$npm run devstarting",
            "$npm run buildrunning",
        ]);
        expect(panel.find("[data-terminal-output]").exists()).toBe(false);

        await lines[0]?.get("button").trigger("click");
        await flushPromises();

        expect(panel.get("[data-terminal-output]").text()).toBe("1\n2");
        expect(reads.map((read) => read.key)).toEqual(["chat.agent-terminal", "chat.terminal-output"]);
    });
});
