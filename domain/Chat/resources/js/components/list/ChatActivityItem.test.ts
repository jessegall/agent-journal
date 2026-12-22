// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatActivityData } from "@generated/types/chat";
import ChatActivityItem from "./ChatActivityItem.vue";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

const labels = { inputLabel: "Input", outputLabel: "Output", noOutputText: "No output yet" };

async function opened(values: Partial<ChatActivityData>) {
    const line = { key: "t1", label: "Bash", line: "ls", icon: "term", input: "{}", output: null, refusal: null };
    const item = mount(ChatActivityItem, { props: { line: { ...line, ...values } as ChatActivityData, labels } });

    await item.get("[data-disclosure-item] > button").trigger("click");

    return item;
}

it("opens a tool to its input and output as JSON", async () => {
    const item = await opened({ input: '{"command":"ls"}', output: '{"stdout":"a.txt"}' });

    expect(item.text()).toContain("ls");
    expect(item.get("[data-json-tree='input']").text()).toContain('"command": "ls"');
    expect(item.get("[data-json-tree='output']").text()).toContain('"stdout": "a.txt"');
});

it("says that a tool has no output yet", async () => {
    const item = await opened({ output: null });

    expect(item.get("[data-chat-activity-no-output]").text()).toBe("No output yet");
});
