// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatActivityList from "./ChatActivityList.vue";

const texts = {
    empty: { icon: "activity" as const, title: "Nothing yet", text: "Tools show here" },
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet",
};

describe("ChatActivityList", () => {
    it("draws each tool with what it was given, and the empty text when there is none", () => {
        const lines = [
            {
                key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
                label: "Bash",
                line: "ls",
                icon: "term" as const,
                input: "{}",
                output: null,
                refusal: null,
            },
            {
                key: "01JBBBBBBBBBBBBBBBBBBBBBBB",
                label: "Task",
                line: null,
                icon: "agents" as const,
                input: "{}",
                output: null,
                refusal: null,
            },
        ];

        const filled = mount(ChatActivityList, { props: { lines, ...texts } });
        const empty = mount(ChatActivityList, { props: { lines: [], ...texts } });

        expect(filled.findAll("[data-disclosure-item]")).toHaveLength(2);
        expect(filled.text()).toContain("ls");
        expect(empty.text()).toContain("Nothing yet");
    });

    it("opens a tool to its input and output as JSON, or says it has no output yet", async () => {
        const lines = [
            {
                key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
                label: "Bash",
                line: "ls",
                icon: "term" as const,
                input: '{"command":"ls"}',
                output: '{"stdout":"a.txt"}',
                refusal: null,
            },
            {
                key: "01JBBBBBBBBBBBBBBBBBBBBBBB",
                label: "Read",
                line: null,
                icon: "file" as const,
                input: "{}",
                output: null,
                refusal: null,
            },
        ];
        const list = mount(ChatActivityList, { props: { lines, ...texts } });
        const rows = list.findAll("[data-disclosure-item] > button");

        await rows[0]?.trigger("click");
        await rows[1]?.trigger("click");

        expect(list.get("[data-json-tree='input']").text()).toContain('"command": "ls"');
        expect(list.get("[data-json-tree='output']").text()).toContain('"stdout": "a.txt"');
        expect(list.get("[data-chat-activity-no-output]").text()).toBe("No output yet");
    });
});
