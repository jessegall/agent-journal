// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatActivityList from "./ChatActivityList.vue";

describe("ChatActivityList", () => {
    it("draws each tool with what it was given, and the empty text when there is none", () => {
        const lines = [
            { key: "01JAAAAAAAAAAAAAAAAAAAAAAA", label: "Bash", line: "ls", icon: "term" as const },
            { key: "01JBBBBBBBBBBBBBBBBBBBBBBB", label: "Task", line: null, icon: "agents" as const },
        ];

        const filled = mount(ChatActivityList, { props: { lines, emptyText: "Nothing yet" } });
        const empty = mount(ChatActivityList, { props: { lines: [], emptyText: "Nothing yet" } });

        expect(filled.findAll("li")).toHaveLength(2);
        expect(filled.text()).toContain("ls");
        expect(empty.text()).toContain("Nothing yet");
    });
});
