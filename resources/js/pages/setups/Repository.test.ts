// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import GithubWay from "@components/projects/GithubWay.vue";
import Repository from "./Repository.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() } }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 3,
    stepKey: "repository",
    setupTitle: "Welcome",
    stage: 2,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Not right now",
};
const page = {
    cursor,
    layout: {
        title: "Connect to GitHub",
        line: "A line",
        back: { label: "Back", choice: "back" },
        options: [],
        isCentred: false,
        isWide: false,
        finishLaterLine: "Finish later",
    },
    cloneLabel: "Clone repository",
    commandChoice: "cli",
    githubAccount: { isConnected: true, login: "octo-owner" },
};
const repository = { id: "9000", fullName: "octo-owner/shop", isPrivate: false, description: null, updatedAt: null };

describe("the repository step", () => {
    it("clones the picked repository on the revision it shows", async () => {
        post.mockClear();
        const view = mount(Repository, { props: page, global: { stubs: { GithubWay: true } } });

        view.getComponent(GithubWay).vm.$emit("update:modelValue", repository);
        await view.vm.$nextTick();
        await view.get("[data-setup-clone]").trigger("click");

        expect(post).toHaveBeenCalledWith(
            expect.stringContaining(`${cursor.runId}/repository`),
            { revision: cursor.revision, repositoryId: "9000", fullName: "octo-owner/shop" },
            expect.anything(),
        );
    });

    it("leads to the one-time command when the owner connects GitHub that way", async () => {
        post.mockClear();
        const unconnected = { ...page, githubAccount: { isConnected: false } };
        const view = mount(Repository, { props: unconnected, global: { stubs: { GithubWay: true } } });

        view.getComponent(GithubWay).vm.$emit("cli");

        expect(view.find("[data-setup-clone]").exists()).toBe(false);
        expect(post).toHaveBeenCalledWith(expect.stringContaining(`${cursor.runId}/choices/cli`), {
            revision: cursor.revision,
        });
    });
});
