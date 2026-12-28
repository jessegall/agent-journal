// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Select from "@components/form/Select.vue";
import type { RepositoryBranchData } from "@generated/types/integrations";

const post = vi.hoisted(() => vi.fn());
const errors = vi.hoisted(() => ({}) as Record<string, string>);

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { errors }, url: "/" }),
    useForm: (values: object) => ({ transform: () => ({ post: (href: string) => post(href, values) }) }),
    router: { reload: vi.fn(), visit: vi.fn() },
}));

const { default: GithubRepositoryPreviewStep } = await import("./GithubRepositoryPreviewStep.vue");

const listed: RepositoryBranchData[] = [
    { name: "main", commit: "a".repeat(40), line: "Commit aaaaaaa" },
    { name: "version-6", commit: "b".repeat(40), line: "Commit bbbbbbb" },
];

function mountStep(branches = listed) {
    return mount(GithubRepositoryPreviewStep, {
        props: {
            layout: { title: "Clone?", line: "", options: [], primary: { label: "Clone" } } as never,
            preview: { repository: "octo-test/hello", branch: "main", commit: "a".repeat(40) },
            branchPicker: { label: "Branch", searchLabel: "Search branches", branches },
            confirmHref: "/confirm",
            connectingStep: { href: "/connecting", dialog: null },
        },
    });
}

beforeEach(() => {
    post.mockClear();
    delete errors.branch;
});

describe("GithubRepositoryPreviewStep", () => {
    it("clones the default branch until another is chosen", async () => {
        const view = mountStep();

        expect(view.get("[data-select-field]").text()).toContain("main");

        await view.get("[data-setup-action]").trigger("click");

        expect(post).toHaveBeenCalledWith("/confirm", {
            repository: "octo-test/hello",
            branch: "main",
            commit: "a".repeat(40),
        });
    });

    it("shows the commit of the chosen branch and clones that one", async () => {
        const view = mountStep();

        await view.getComponent(Select).setValue("version-6");

        expect(view.get("[data-select-field]").text()).toContain("Commit bbbbbbb");

        await view.get("[data-setup-action]").trigger("click");

        expect(post).toHaveBeenCalledWith("/confirm", {
            repository: "octo-test/hello",
            branch: "version-6",
            commit: "b".repeat(40),
        });
    });

    it("clones an empty repository without a commit", async () => {
        const view = mountStep([{ name: "main", commit: null, line: "Empty" }]);

        expect(view.get("[data-select-field]").text()).toContain("Empty");

        await view.get("[data-setup-action]").trigger("click");

        expect(post).toHaveBeenCalledWith("/confirm", {
            repository: "octo-test/hello",
            branch: "main",
            commit: null,
        });
    });

    it("says at the field why a branch was refused", () => {
        errors.branch = "octo-test/hello has no branch named version-6.";

        expect(mountStep().text()).toContain(errors.branch);
    });
});
