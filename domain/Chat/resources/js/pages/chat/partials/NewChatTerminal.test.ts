// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import NewChatTerminal from "./NewChatTerminal.vue";

const terminals = [
    { key: "claude", label: "Claude Code", mark: null },
    { key: "codex", label: "Codex", mark: null },
] as never[];

const project = {
    option: { value: "atlas", label: "Atlas", note: null, isUnavailable: false, icon: "laptop", dialog: null },
    startCommand: null,
    terminalCommand: "cd '/projects/atlas' && journal",
    folders: [],
    createHref: null,
    nameLimit: null,
    menu: null,
};

function terminalWith(projects: unknown[]) {
    return mount(NewChatTerminal, {
        props: { projects: projects as never[], terminals, chosen: "" },
        global: { stubs: { ProjectMenu: true } },
    });
}

describe("NewChatTerminal", () => {
    it("shows the command of a project on your machine, with a way to the box", async () => {
        const terminal = terminalWith([project]);

        expect(terminal.get("[data-command-text]").text()).toBe(`${project.terminalCommand} claude`);

        await terminal.get("[data-where-elsewhere]").trigger("click");

        expect(terminal.emitted("elsewhere")).toHaveLength(1);
    });

    it("holds what links a folder instead of a command and a choice, without a project", () => {
        const terminal = mount(NewChatTerminal, {
            props: { projects: [], terminals, chosen: "" },
            slots: { link: "<p data-link-panel />" },
        });

        expect(terminal.find("[data-link-panel]").exists()).toBe(true);
        expect(terminal.find("[role=radiogroup]").exists()).toBe(false);
        expect(terminal.find("[data-command-text]").exists()).toBe(false);
    });
});
