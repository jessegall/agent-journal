// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ProjectChoiceData } from "@generated/types/chat";
import ProjectMenu from "../../../components/menu/ProjectMenu.vue";
import NewChatTerminal from "./NewChatTerminal.vue";

const waitedFor = vi.hoisted((): { page: () => unknown } => ({ page: () => null }));

vi.mock("../../../exports/useWaitingPage", () => ({
    useWaitingPage: (page: () => unknown) => {
        waitedFor.page = page;
    },
}));

const terminals = [
    { key: "claude", label: "Claude Code", mark: null },
    { key: "codex", label: "Codex", mark: null },
] as never[];

const project: ProjectChoiceData = {
    option: {
        value: "atlas",
        label: "Atlas",
        parentValue: null,
        note: null,
        isUnavailable: false,
        icon: "laptop",
        dialog: null,
        dangerSubmit: null,
    },
    startCommand: null,
    terminalCommand: "cd '/projects/atlas' && journal",
    folders: [],
    createHref: null,
    nameLimit: null,
    menu: null,
    retry: null,
};

function terminalWith(projects: unknown[], offersLink = true) {
    return mount(NewChatTerminal, {
        props: {
            projects: projects as ProjectChoiceData[],
            terminals,
            offersLink,
        },
        slots: { link: "<p data-link-panel />" },
    });
}

function choose(terminal: ReturnType<typeof terminalWith>, value: string) {
    terminal.findComponent(ProjectMenu).vm.$emit("choose", value);

    return terminal.vm.$nextTick();
}

describe("NewChatTerminal", () => {
    it("starts on a new project with what links a folder, and no program choice", () => {
        const terminal = terminalWith([project]);

        expect(terminal.findComponent(ProjectMenu).props("chosen")).toBe("");
        expect(terminal.find("[data-link-panel]").exists()).toBe(true);
        expect(terminal.find("[role=radiogroup]").exists()).toBe(false);
        expect(terminal.find("[data-command-text]").exists()).toBe(false);
    });

    it("shows the command of a chosen project, and the link again for a new one", async () => {
        const elsewhere = { ...project, terminalCommand: null, option: { ...project.option, value: "far" } };
        const terminal = terminalWith([project, elsewhere]);
        const offered = terminal.findComponent(ProjectMenu).props("projects") as ProjectChoiceData[];

        expect(offered.map((candidate) => candidate.option.value)).toEqual(["atlas"]);

        await choose(terminal, "atlas");

        expect(terminal.get("[data-command-text]").text()).toBe(`${project.terminalCommand} claude`);
        expect(terminal.find("[role=radiogroup]").exists()).toBe(true);

        await choose(terminal, "");

        expect(terminal.find("[data-link-panel]").exists()).toBe(true);
    });

    it("starts on the first project with a command where nothing can be linked", () => {
        const terminal = terminalWith([project], false);

        expect(terminal.findComponent(ProjectMenu).props("chosen")).toBe("atlas");
    });

    it("waits for a chat in the picked project, and for none while a new one is chosen", async () => {
        const terminal = terminalWith([project]);

        expect(waitedFor.page()).toBeNull();

        await choose(terminal, "atlas");

        expect(waitedFor.page()).toEqual({ project: "atlas", until: null });
    });
});
