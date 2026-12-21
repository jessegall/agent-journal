// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { translate } from "@shared/translate";
import type { ChatFileEditData, ChatSubagentData, SubagentActivityData } from "@generated/types/chat";
import type { PanelItemData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url: "/chats/1/subagents/2" }),
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: SubagentReader } = await import("./SubagentReader.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const COMMAND: SubagentActivityData = {
    key: "2",
    icon: "term",
    words: "Counts the routes",
    isRawCommand: false,
    names: [],
    command: {
        key: "2",
        prompt: "$",
        text: "grep -c Route routes.php",
        output: "42",
        refusal: null,
        contextMenu: null,
    },
    failure: null,
    startedAt: "2026-12-21T10:00:00Z",
    finishedAt: "2026-12-21T10:00:05Z",
};

const FILES: SubagentActivityData = {
    ...COMMAND,
    key: "1",
    icon: "book",
    words: "Read 2 files",
    names: ["routes/web.php", "routes/api.php"],
    command: null,
};

const EDIT: ChatFileEditData = {
    key: "9",
    change: {
        path: "domain/Chat/x.vue",
        copy: null,
        added: 1,
        removed: 0,
        entries: [
            { type: "context", text: "const defaults = {};" },
            { type: "add", text: "const isOpen = true;" },
        ],
    },
};

const SUBAGENT: ChatSubagentData = {
    key: "2",
    name: "Wren",
    parentName: "Juniper",
    reader: {
        title: "Count the routes",
        facts: [],
        badge: null,
        contextMenu: null,
        menu: null,
        fields: [],
        settings: [],
        hasFoldedBody: false,
        textBlocks: [],
        sections: [],
        factSections: [],
        notices: [],
    },
    stop: null,
    now: null,
    reportHtml: null,
    changedAt: "2026-12-21T10:01:00Z",
    work: "Count the routes of every domain.",
    records: [],
    log: [],
    messages: [],
    activity: [COMMAND, FILES],
    files: [{ path: "domain/Chat/x.vue", added: 3, removed: 1, edits: [EDIT], contextMenu: null }],
};

const TAB_KEY = "chat-subagent-tab";

function draw(subagent: Partial<ChatSubagentData> = {}) {
    return mount(menuHosted(SubagentReader), { props: { subagent: { ...SUBAGENT, ...subagent } } });
}

function task(key: string, isFinished: boolean): PanelItemData {
    return {
        key,
        label: `Task ${key}`,
        number: null,
        badge: null,
        icon: null,
        iconStatusLabel: null,
        line: null,
        facts: null,
        note: null,
        href: null,
        contextMenu: null,
        settings: [],
        group: { key: "status", label: "", isFolded: isFinished },
    } as unknown as PanelItemData;
}

async function chosenTab(view: ReturnType<typeof draw>): Promise<string> {
    await view.vm.$nextTick();

    return view.get('[role="tab"][aria-selected="true"]').text();
}

beforeEach(() => localStorage.clear());

it("shows the newest it did and its brief while it wrote nothing in a log", () => {
    const overview = draw().get("[data-subagent-overview]");

    expect(overview.text()).toContain("Count the routes of every domain.");
    expect(overview.findAll("[data-subagent-activity-line]")).toHaveLength(2);
});

it("shows a running command with elapsed time and removes the timer when the agent thinks again", async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date("2026-12-21T10:00:02Z"));
    const now = {
        status: "running" as const,
        label: "Running",
        line: "· npm test",
        text: null,
        runningSince: "2026-12-21T10:00:00Z",
    };
    const view = draw({ now });

    try {
        const status = view.get("[data-subagent-now]");
        expect(status.get("[data-chat-state]").text()).toBe("Running");
        expect(status.get("[data-chat-agent-note]").text()).toBe("· npm test");
        expect(status.get("[data-agent-elapsed]").text()).toBe("2 s");

        await vi.advanceTimersByTimeAsync(1000);
        expect(status.get("[data-agent-elapsed]").text()).toBe("3 s");

        await view.setProps({ subagent: {
            ...SUBAGENT,
            now: { ...now, label: "Thinking", line: null, runningSince: null },
        } });
        expect(status.get("[data-chat-state]").text()).toBe("Thinking");
        expect(status.find("[data-agent-elapsed]").exists()).toBe(false);
    } finally {
        view.unmount();
        vi.useRealTimers();
    }
});

it("shows the log in place of what it did, the older lines behind a button", async () => {
    const log = ["5", "4", "3", "2"].map((key) => ({
        key,
        recordLabel: "Task 7",
        href: "/tasks/7",
        text: `Line ${key}`,
        isImportant: false,
        writtenAt: "2026-12-21T10:00:00Z",
    }));

    const overview = draw({ log }).get("[data-subagent-overview]");

    expect(overview.find("[data-subagent-activity-line]").exists()).toBe(false);
    expect(overview.findAll("[data-subagent-log-line]")).toHaveLength(3);

    await overview.get("[data-subagent-more]").trigger("click");

    expect(overview.findAll("[data-subagent-log-line]")).toHaveLength(4);
});

it("folds the finished tasks behind their number", async () => {
    const records = draw({ records: [task("1", false), task("2", true)] }).get("[data-subagent-records]");

    expect(records.findAll("[data-panel-item]")).toHaveLength(1);

    await records.get("[data-subagent-more]").trigger("click");

    expect(records.findAll("[data-panel-item]")).toHaveLength(2);
});

it("opens a command to what it printed and several files to their names", async () => {
    const lines = draw().findAll('[role="tabpanel"]')[2].findAll("[data-subagent-activity-line]");

    expect(lines[0].text()).not.toContain("grep");

    await lines[0].get("button").trigger("click");
    await lines[1].get("button").trigger("click");

    expect(lines[0].text()).toContain("grep -c Route routes.php");
    expect(lines[0].text()).toContain("42");
    expect(lines[1].text()).toContain("routes/api.php");
});

it("names the files it changed with their lines, each opening to its changes", async () => {
    const files = draw().get("[data-subagent-files]");

    expect(files.text()).toContain("x.vue");
    expect(files.text()).toContain("+3");
    expect(files.text()).toContain("−1");

    await files.get("[data-chat-edited-file] button").trigger("click");

    expect(files.text()).toContain("const isOpen = true;");
    expect(files.text()).not.toContain("const defaults = {};");
});

it("applies the subagent's saved file view options", async () => {
    localStorage.setItem("chat-file-edits:subagent:opening", "open");
    localStorage.setItem("chat-file-edits:subagent:lines", "whole");
    localStorage.setItem(TAB_KEY, "files");

    const view = draw();
    await view.vm.$nextTick();

    const files = view.get("[data-subagent-files]");
    expect(files.find("[data-view-menu]").exists()).toBe(true);
    expect(files.findAll("[data-chat-diff-row]")).toHaveLength(2);
    expect(files.text()).toContain("const defaults = {};");
});

it("opens on the tab used last", async () => {
    const view = draw();

    await view.findAll('[role="tab"]')[4].trigger("click");

    expect(await chosenTab(draw({ key: "3" }))).toBe(translate("chat.frontend.reader.subagent_reader.terminal"));
});

it("opens on the overview when a report came in since the viewer last saw it, and only that once", async () => {
    localStorage.setItem(TAB_KEY, "terminal");

    const overview = translate("chat.frontend.reader.subagent_reader.overview");
    const terminal = translate("chat.frontend.reader.subagent_reader.terminal");

    expect(await chosenTab(draw({ reportHtml: "<p>There are 42.</p>" }))).toBe(overview);
    expect(await chosenTab(draw({ reportHtml: "<p>There are 42.</p>" }))).toBe(terminal);
});
