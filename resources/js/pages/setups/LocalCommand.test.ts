// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import LocalCommand from "./LocalCommand.vue";

const post = vi.hoisted(() => vi.fn());
const reload = vi.hoisted(() => vi.fn());
const httpPost = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: { post, reload, visit: vi.fn() },
    usePage: () => ({ flash: {} }),
    useHttp: (form: Record<string, unknown>) => ({ ...form, processing: false, post: httpPost }),
}));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 3,
    stepKey: "local-command",
    setupTitle: "Welcome",
    stage: 2,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Skip",
};
const page = {
    cursor,
    layout: {
        title: "Local project",
        line: "A line",
        back: { label: "Back", choice: "back" },
        options: [],
        isCentred: false,
        isWide: true,
    },
    instructions: ["Agents run in your project's folder.", "They use your login.", "Your machine must be on."],
    commandLabel: "Run this in your project's folder:",
    issueLabel: "Show a new command",
    connectingLine: "Connecting",
    expiredLine: "Expired",
    notes: [],
    awaitedAttempt: null,
};
const later = new Date(Date.now() + 600_000).toISOString();

describe("the local project step", () => {
    it("asks for a command on the revision it shows as soon as it opens", () => {
        mount(LocalCommand, { props: page });

        expect(httpPost).toHaveBeenCalledWith(expect.stringContaining(cursor.runId), expect.anything());
    });

    it("shows the server's note and no instructions on a journal of the owner's machine", () => {
        const note = "Turn on the system bridge.";

        const view = mount(LocalCommand, { props: { ...page, instructions: [], notes: [note] } });

        expect(view.get("[data-setup-note]").text()).toBe(note);
        expect(view.find("[data-setup-instructions]").exists()).toBe(false);
    });

    it("confirms the folder once the machine reported it", () => {
        const awaitedAttempt = {
            id: "01J0000000000000000ATTEMPT",
            status: "reported" as const,
            folderName: null,
            reportedPath: "/Users/lee/tunler",
            hostMachineName: "lees-mac",
            expiresAt: later,
        };

        const view = mount(LocalCommand, { props: { ...page, awaitedAttempt } });

        expect(view.find("[data-setup-connecting]").exists()).toBe(true);
        expect(post).toHaveBeenCalledWith(expect.stringContaining(`${cursor.runId}/folder`), {
            revision: cursor.revision,
        });
    });
});
