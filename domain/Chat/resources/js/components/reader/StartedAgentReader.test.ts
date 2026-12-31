// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { computed, defineComponent, h, ref } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { provideRecordPageVisit, type RecordPageVisit } from "@shared/recordPageVisit";
import { translate } from "@shared/translate";
import type { ReloadOptions } from "@inertiajs/core";
import type {
    ChatEditedFileData,
    ChatFileEditData,
    StartedAgentData,
    StartedAgentNowData,
    ChatTerminalLineData,
    StartedAgentActivityData,
    StartedAgentOverviewData,
} from "@generated/types/chat";
import type { ChildScreenTabData, PanelItemData } from "@generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/chats/1/subagents/2" }),
    router: {
        reload: (options: ReloadOptions) => {
            const fileEditDetails = [{ path: "domain/Chat/x.vue", editKey: EDIT.key, edits: [EDIT] }];
            const childCalls = [{ key: "2", input: "{}", output: null, command: WHOLE_COMMAND, refusal: null }];
            const page = { props: { fileEditDetails, childCalls } };
            options.onSuccess?.(page as unknown as Parameters<NonNullable<ReloadOptions["onSuccess"]>>[0]);
            options.onFinish?.({} as Parameters<NonNullable<ReloadOptions["onFinish"]>>[0]);
        },
        on: () => () => undefined,
    },
    http: { onRequest: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: () => undefined }));

const { default: StartedAgentReader } = await import("./StartedAgentReader.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const COMMAND: StartedAgentActivityData = {
    key: "2",
    icon: "term",
    words: "Counts the routes",
    isRawCommand: false,
    names: [],
    opensToCall: true,
    failure: null,
    startedAt: "2026-12-21T10:00:00Z",
    finishedAt: "2026-12-21T10:00:05Z",
};

const WHOLE_COMMAND: ChatTerminalLineData = {
    key: "2",
    prompt: "$",
    text: "grep -c Route routes.php",
    output: "42",
    refusal: null,
    contextMenu: null,
    isOutputLeftOut: false,
    processLabel: null,
};

const FILES: StartedAgentActivityData = {
    ...COMMAND,
    key: "1",
    icon: "book",
    words: "Read 2 files",
    names: ["routes/web.php", "routes/api.php"],
    opensToCall: false,
};

const EDIT: ChatFileEditData = {
    key: "9",
    entries: [
        { type: "context", text: "const defaults = {};" },
        { type: "add", text: "const isOpen = true;" },
    ],
};

const SUBAGENT: StartedAgentData = {
    key: "2",
    name: "Wren",
    parentName: "Juniper",
    reader: {
        image: null,
        title: "Count the routes",
        facts: [],
        badge: null,
        contextMenu: null,
        menu: null,
        fields: [],
        settings: [],
        pills: [],
        hasFoldedBody: false,
        textBlocks: [],
        sections: [],
        factSections: [],
        notices: [],
    },
    stop: null,
};

const OVERVIEW: StartedAgentOverviewData = {
    reportHtml: null,
    work: "Count the routes of every domain.",
    records: [],
    log: [],
    activity: [COMMAND, FILES],
};

const CHANGED: ChatEditedFileData[] = [
    {
        path: "domain/Chat/x.vue",
        displayPath: "domain/Chat/x.vue",
        editedAt: "2026-11-03T12:19:00+00:00",
        added: 3,
        removed: 1,
        editKey: EDIT.key,
        gitMove: null,
        contextMenu: null,
    },
];

const TABS: ChildScreenTabData[] = (["overview", "chat", "activity", "files", "terminal"] as const).map((key) => ({
    key,
    href: `/chats/1/subagents/2/${key}`,
    label: translate(`chat.frontend.reader.started_agent_reader.${key}`),
    icon: "page",
}));

const TAB_DATA = {
    activity: [COMMAND, FILES],
    files: CHANGED,
    commands: [WHOLE_COMMAND],
};

function draw(
    overview: Partial<StartedAgentOverviewData> = {},
    activeTab = "overview",
    now: StartedAgentNowData | null = null,
) {
    return mount(menuHosted(StartedAgentReader), {
        props: {
            child: SUBAGENT,
            now,
            tabs: TABS,
            activeTab,
            overview: { ...OVERVIEW, ...overview },
            ...TAB_DATA,
        },
    });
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
        mark: null,
        aside: null,
        noteLine: null,
        note: null,
        href: null,
        contextMenu: null,
        isOutputLeftOut: false,
        settings: [],
        pills: [],
        group: { key: "status", label: "", isFolded: false },
        hasEnded: isFinished,
        noteTime: null,
    } as unknown as PanelItemData;
}

beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
});

it("shows the newest it did and its brief while it wrote nothing in a log", () => {
    const overview = draw().get("[data-started-agent-overview]");

    expect(overview.text()).toContain("Count the routes of every domain.");
    expect(overview.findAll("[data-started-agent-activity-line]")).toHaveLength(2);
});

it("shows what it does as the agent's own line with elapsed time and removes the timer when the tool is done", async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date("2026-12-21T10:00:02Z"));
    const now = {
        status: "running" as const,
        label: "Working",
        line: "Ran the tests",
        text: null,
        runningSince: "2026-12-21T10:00:00Z",
    };
    const view = draw({}, "overview", now);

    try {
        const status = view.get("[data-started-agent-now]");
        expect(status.get("[data-chat-state]").text()).toBe("Working");
        expect(status.get("[data-chat-activity-line]").text()).toBe("Ran the tests");
        expect(status.get("[data-agent-elapsed]").text()).toBe("2 s");

        await vi.advanceTimersByTimeAsync(1000);
        expect(status.get("[data-agent-elapsed]").text()).toBe("3 s");

        await view.setProps({
            now: { ...now, label: "Thinking", line: null, runningSince: null },
        });
        expect(status.find("[data-agent-elapsed]").exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(1000);
        expect(status.get("[data-chat-state]").text()).toBe("Thinking");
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

    const overview = draw({ log, activity: [] }).get("[data-started-agent-overview]");

    expect(overview.find("[data-started-agent-activity-line]").exists()).toBe(false);
    expect(overview.findAll("[data-started-agent-log-line]")).toHaveLength(3);

    await overview.get("[data-started-agent-more]").trigger("click");

    expect(overview.findAll("[data-started-agent-log-line]")).toHaveLength(4);
});

it("folds the finished tasks behind their number", async () => {
    const records = draw({ records: [task("1", false), task("2", true)] }).get("[data-started-agent-records]");

    expect(records.findAll("[data-panel-item]")).toHaveLength(1);

    await records.get("[data-started-agent-more]").trigger("click");

    expect(records.findAll("[data-panel-item]")).toHaveLength(2);
});

it("opens a command to the whole of it with what it printed, and several files to their names", async () => {
    const lines = draw({}, "activity").findAll("[data-started-agent-activity-line]");

    expect(lines[0].text()).not.toContain("grep");

    await lines[0].get("button").trigger("click");
    await lines[1].get("button").trigger("click");

    expect(lines[0].text()).toContain("grep -c Route routes.php");
    expect(lines[0].text()).toContain("42");
    expect(lines[1].text()).toContain("routes/api.php");
});

it("names the files it changed with their lines, each opening to its changes", async () => {
    const files = draw({}, "files").get("[data-started-agent-files]");

    expect(files.text()).toContain("x.vue");
    expect(files.text()).toContain("+3");
    expect(files.text()).toContain("−1");

    await files.get("[data-chat-edited-file] button").trigger("click");

    expect(files.text()).toContain("const isOpen = true;");
    expect(files.text()).not.toContain("const defaults = {};");
});

it("applies the child's saved file view options", async () => {
    localStorage.setItem("chat-file-edits:child:opening", "open");
    localStorage.setItem("chat-file-edits:child:lines", "whole");

    const view = draw({}, "files");
    await view.vm.$nextTick();

    const files = view.get("[data-started-agent-files]");
    expect(files.find("[data-view-menu]").exists()).toBe(true);
    expect(files.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(2);
    expect(files.text()).toContain("const defaults = {};");
});

it("uses the supplied links and keeps the selected child page when the report changes", async () => {
    const view = draw({}, "terminal");
    const selected = () => view.get('[role="tab"][aria-selected="true"]').attributes("href");

    expect(view.findAll('[role="tab"]').map((tab) => tab.attributes("href"))).toEqual(TABS.map((tab) => tab.href));
    expect(selected()).toBe("/chats/1/subagents/2/terminal");
    await view.setProps({ overview: { ...OVERVIEW, reportHtml: "<p>There are 42.</p>" } });
    expect(selected()).toBe("/chats/1/subagents/2/terminal");
    await view.setProps({ activeTab: "overview" });
    expect(selected()).toBe("/chats/1/subagents/2/overview");
    expect(view.get("[data-started-agent-overview]").text()).toContain("There are 42.");
});

it("keeps its header and tabs and changes only what is below them while another tab comes", async () => {
    const asked = ref<RecordPageVisit | null>(null);
    const tryAgain = vi.fn();
    const Panel = defineComponent({
        props: ["activeTab"],
        setup(props) {
            provideRecordPageVisit({ visit: computed(() => asked.value), tryAgain });

            return () =>
                h(StartedAgentReader, {
                    child: SUBAGENT,
                    tabs: TABS,
                    activeTab: props.activeTab,
                    overview: OVERVIEW,
                    ...TAB_DATA,
                });
        },
    });
    const view = mount(menuHosted(Panel), { props: { activeTab: "overview" } });
    const row = view.get('[role="tablist"]').element;
    const selected = () => view.get('[role="tab"][aria-selected="true"]').attributes("href");

    asked.value = { path: "/chats/1/subagents/2/files", hasFailed: false };
    await view.vm.$nextTick();

    expect(selected()).toBe("/chats/1/subagents/2/files");
    expect(view.find("[data-panel-loading]").exists()).toBe(true);
    expect(view.find("[data-started-agent-overview]").exists()).toBe(false);

    asked.value = { path: "/chats/1/subagents/2/files", hasFailed: true };
    await view.vm.$nextTick();
    await view.get("[data-panel-failed] button").trigger("click");

    expect(tryAgain).toHaveBeenCalledOnce();

    asked.value = null;
    await view.setProps({ activeTab: "files" });

    expect(view.find("[data-started-agent-files]").exists()).toBe(true);
    expect(view.get('[role="tablist"]').element).toBe(row);
});
