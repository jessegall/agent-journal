// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import LocalCommand from "./LocalCommand.vue";

const post = vi.hoisted(() => vi.fn());
const reload = vi.hoisted(() => vi.fn());
const httpPost = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    router: { post, reload, visit: vi.fn() },
    useHttp: (form: Record<string, unknown>) => ({ ...form, processing: false, post: httpPost }),
}));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 3,
    stepKey: "local-command",
    setupTitle: "Welcome",
    position: 2,
    stepCount: 4,
    dismissLabel: "Not right now",
};
const page = {
    cursor,
    title: "Use your local project",
    line: "A line",
    instructions: ["Open a terminal.", "Run the command.", "Come back."],
    issueLabel: "Show the command",
    waitingLine: "Waiting",
    connectingLine: "Connecting",
    expiredLine: "Expired",
    backChoice: "back",
    repositoryChoice: "repository",
    repositoryLabel: "Start from a GitHub repository instead",
    backLabel: "Back",
};
const later = new Date(Date.now() + 600_000).toISOString();

describe("the local project step", () => {
    it("asks for a command on the revision it shows", async () => {
        const view = mount(LocalCommand, { props: page });

        await view.get("[data-setup-issue]").trigger("click");

        expect(httpPost).toHaveBeenCalledWith(expect.stringContaining(cursor.runId), expect.anything());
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
