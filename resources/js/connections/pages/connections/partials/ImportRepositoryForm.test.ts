// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

type Outcome = { onAccepted: (flash: Record<string, unknown>) => void; onUncertain: () => void; onFinish: () => void };
const posts: Array<{ url: string; body: Record<string, unknown>; key: string; outcome: Outcome }> = [];

vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, key: string, outcome: Outcome) =>
        posts.push({ url, body, key, outcome }),
}));
vi.mock("@generated/routes/connections/imports", () => ({
    store: () => ({ url: "/project-connections/imports" }),
    retry: (id: string) => ({ url: `/project-connections/imports/${id}/retry` }),
    privateMethod: () => ({ url: "/project-connections/imports/private" }),
}));
vi.mock("@generated/routes/connections", () => ({
    integrations: () => ({ url: "/connections/integrations" }),
}));

const { default: ImportRepositoryForm } = await import("./ImportRepositoryForm.vue");

function form(imports: Array<Record<string, unknown>> = []) {
    return mount(ImportRepositoryForm, { props: { imports: imports as never, accounts: [], search: { matches: [], failure: null } } });
}

async function clone(view: ReturnType<typeof form>, address: string) {
    await view.get("[data-import-address] input, input").setValue(address);
    await view.get("form").trigger("submit");
}

describe("New project from Git", () => {
    it.each([
        ["", "Give the address of a Git repository."],
        ["http://github.com/acme/shop.git", "Only an https address can be cloned."],
        ["https://bot:secret@github.com/acme/shop.git", "Remove the sign-in or token from the address."],
        ["https://github.com/acme/shop.git?token=x", "Remove the sign-in or token from the address."],
    ])("refuses %s before anything is sent", async (address, problem) => {
        posts.length = 0;
        const view = form();

        await clone(view, address);

        expect(posts).toHaveLength(0);
        expect(view.text()).toContain(problem);
    });

    it("sends the address under one request id, and the same id again after a lost answer", async () => {
        posts.length = 0;
        const view = form();

        await clone(view, " https://github.com/acme/shop.git ");
        posts[0].outcome.onUncertain();
        posts[0].outcome.onFinish();
        await clone(view, "https://github.com/acme/shop.git");

        expect(posts[0].body).toEqual({ requestId: posts[0].key, repository: "https://github.com/acme/shop.git" });
        expect(posts[1].key).toBe(posts[0].key);
    });

    it("shows each import as it stands and offers Try again on a failed one", async () => {
        posts.length = 0;
        const view = form([
            { id: "import-2", label: "shop", status: "cloning", failure: null, projectId: null },
            {
                id: "import-1",
                label: "blog",
                status: "failed",
                failure: "The repository could not be reached: try again.",
                projectId: null,
            },
        ]);

        expect(view.get('[data-import-row="import-2"]').text()).toContain("Cloning on the journal server…");
        await view.get('[data-import-row="import-1"] [data-import-retry]').trigger("click");

        expect(posts[0].url).toBe("/project-connections/imports/import-1/retry");
    });
});
