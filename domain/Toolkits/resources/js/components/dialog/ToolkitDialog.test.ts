// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { ToolkitEditorData, ToolkitEditorReviewData } from "@/generated/types/toolkits";

type ReloadOptions = { only: string[]; data: Record<string, unknown>; onSuccess?: () => void };

const reload = vi.fn<(options: ReloadOptions) => void>();
const post = vi.fn<(href: string, values: Record<string, unknown>) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: ReloadOptions) => {
            reload(options);
            options.onSuccess?.();
        },
        replaceProp: () => undefined,
        post: (href: string, values: Record<string, unknown>) => post(href, values),
    },
    usePage: () => ({ props: { errors: {} } }),
}));

const { default: ToolkitDialog } = await import("./ToolkitDialog.vue");

const editor: ToolkitEditorData = {
    name: "Copy of Python",
    note: "",
    held: ["python@1"],
    picks: [
        { pin: "python@1", name: "Python", type: "Tool", commands: ["python", "python3"] },
        { pin: "search@1", name: "Search", type: "Toolkit", commands: ["rg", "fd"] },
        { pin: "jq@1", name: "jq", type: "Tool", commands: ["jq"] },
    ],
    saveHref: "/actions/create",
    version: 0,
};

function reviewOf(asked: string, values: Partial<ToolkitEditorReviewData> = {}): ToolkitEditorReviewData {
    return {
        asked,
        key: "copy-of-python",
        definition: { type: "toolkit", value: { tools: [], includes: [] } },
        commands: ["python", "python3"],
        problem: "",
        preview: "fingerprint",
        ...values,
    };
}

describe("ToolkitDialog", () => {
    let dialog: VueWrapper;

    beforeEach(async () => {
        vi.useFakeTimers();
        reload.mockClear();
        post.mockClear();
        dialog = mount(ToolkitDialog, { attachTo: document.body, props: { mode: "copy" } });
        await dialog.setProps({ editor });
    });

    afterEach(() => {
        dialog.unmount();
        vi.useRealTimers();
    });

    const find = (selector: string) => document.body.querySelector<HTMLElement>(selector);

    const save = () => find("[data-toolkit-save]") as HTMLButtonElement;

    it("asks once for the review of what is filled in, and saves only what was reviewed", async () => {
        (find('[data-pick="search@1"]') as HTMLInputElement).click();
        await dialog.vm.$nextTick();
        vi.runAllTimers();

        expect(reload.mock.calls.filter(([options]) => options.only[0] === "editorReview")).toHaveLength(1);
        expect(reload.mock.calls.at(-1)?.[0].data).toEqual({
            mode: "copy",
            named: "Copy of Python",
            picks: ["python@1", "search@1"],
        });

        await dialog.setProps({ editorReview: reviewOf("Copy of Python python@1") });

        expect(save().disabled).toBe(true);

        await dialog.setProps({ editorReview: reviewOf("Copy of Python python@1 search@1") });

        expect(save().disabled).toBe(false);

        save().click();

        expect(post).toHaveBeenCalledWith("/actions/create", {
            key: "copy-of-python",
            name: "Copy of Python",
            version: 0,
            definition: { type: "toolkit", value: { tools: [], includes: [] } },
            preview: "fingerprint",
        });
    });

    it("says why a toolkit cannot be saved", async () => {
        const refused = reviewOf("Copy of Python python@1", { problem: "Remove one of them.", preview: "" });

        await dialog.setProps({ editorReview: refused });

        expect(find("[data-toolkit-summary]")?.textContent).toContain(refused.problem);
        expect(save().disabled).toBe(true);
    });

    it("searches by name and command, and keeps what the toolkit held in sight", async () => {
        const search = find("[data-pick-search] input") ?? find("input[data-pick-search]");

        (search as HTMLInputElement).value = "fd";
        search?.dispatchEvent(new Event("input"));
        await dialog.vm.$nextTick();

        expect(find('[data-pick="search@1"]')).not.toBeNull();
        expect(find('[data-pick="python@1"]')).not.toBeNull();
        expect(find('[data-pick="jq@1"]')).toBeNull();
    });
});
