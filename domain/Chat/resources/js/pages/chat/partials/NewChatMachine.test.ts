// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatFolderData } from "@generated/types/chat";
import OwnMachineMenu from "../../../components/menu/OwnMachineMenu.vue";
import NewChatMachine from "./NewChatMachine.vue";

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

const folder: ChatFolderData = {
    id: "chat-1",
    project: "atlas",
    name: "Atlas",
    path: "/home/ada/atlas",
    argument: "'/home/ada/atlas'",
    machine: "Studio",
    machineKey: "studio",
    isOnline: true,
    skipsPermissionsWith: [],
};

function writtenFor(page: ReturnType<typeof pageWith>) {
    return page.emitted("update:writing")?.at(-1)?.[0] ?? null;
}

function pageWith(folders: ChatFolderData[], offersLink = true) {
    return mount(NewChatMachine, {
        props: { folders, terminals, offersLink },
        slots: { link: "<p data-link-panel />" },
    });
}

beforeEach(() => localStorage.clear());

describe("NewChatMachine", () => {
    it("lists the folders of the machine and writes the first message in the picked one", async () => {
        const page = pageWith([folder]);

        expect(writtenFor(page)).toBeNull();

        await page.get("[data-folder=atlas]").trigger("click");

        expect(writtenFor(page)).toEqual({ folder, offline: null });
        expect(page.find("[data-command-text]").exists()).toBe(false);
        expect(waitedFor.page()).toBeNull();
    });

    it("gives a command that works from any folder for a terminal, and remembers the choice", async () => {
        const page = pageWith([folder]);

        await page.get("[data-folder=atlas]").trigger("click");
        await page.get("[data-segment=terminal]").trigger("click");

        expect(page.get("[data-command-text]").text()).toBe("journal claude '/home/ada/atlas'");
        expect(waitedFor.page()).toEqual({ project: "atlas", until: null });
        expect(pageWith([folder]).get("[data-command-text]").text()).toBe("journal claude '/home/ada/atlas'");
    });

    it("says that an offline machine starts later, with the command", async () => {
        const page = pageWith([{ ...folder, isOnline: false }]);

        await page.get("[data-folder=atlas]").trigger("click");

        expect(writtenFor(page)).toMatchObject({
            offline: {
                text: expect.stringContaining("Studio is offline"),
                command: "journal claude '/home/ada/atlas'",
            },
        });
    });

    it("asks for the folder again when the machine it was picked on is gone", async () => {
        const page = pageWith([folder]);

        await page.get("[data-folder=atlas]").trigger("click");

        const elsewhere = pageWith([{ ...folder, id: "chat-2", machine: "Laptop", machineKey: "laptop" }]);

        expect(writtenFor(elsewhere)).toBeNull();
        expect(elsewhere.find("[data-folder-list]").exists()).toBe(true);
    });

    it("shows what links a folder when no folder is known, and when another machine is connected", async () => {
        expect(pageWith([]).find("[data-link-panel]").exists()).toBe(true);
        expect(pageWith([], false).find("[data-link-panel]").exists()).toBe(false);

        const page = pageWith([folder]);
        page.findComponent(OwnMachineMenu).vm.$emit("connect");
        await page.vm.$nextTick();

        expect(page.find("[data-link-panel]").exists()).toBe(true);
    });
});
