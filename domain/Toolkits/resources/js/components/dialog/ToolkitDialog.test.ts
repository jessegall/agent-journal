// @vitest-environment happy-dom
import type { VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { bringDialogContent, closeOpenedDialog, mountOpenedDialog } from "@shared/testing/openedDialog";
import type { ToolEditorData, ToolkitEditorData, ToolkitEditorReviewData } from "@generated/types/toolkits";

type ReloadOptions = {
    only: string[];
    data: Record<string, unknown>;
    onSuccess?: () => void;
    onFinish?: () => void;
};

type PostOptions = { onSuccess?: (page: { flash: Record<string, unknown> }) => void };

const reload = vi.fn<(options: ReloadOptions) => void>();
const post = vi.fn<(href: string, values: Record<string, unknown>, options: PostOptions) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: ReloadOptions) => {
            reload(options);
            options.onSuccess?.();
            options.onFinish?.();
        },
        replaceProp: () => undefined,
    },
    useForm: (values: Record<string, unknown>) => ({
        post: (href: string, options: PostOptions) => post(href, values, options),
    }),
    usePage: () => ({ props: { errors: {} }, url: "/" }),
}));

vi.mock("@shared/usePageActions", () => ({
    useHostedActions: () => ({ linkOf: () => undefined, choose: () => undefined }),
}));

const { default: ToolkitDialog } = await import("./ToolkitDialog.vue");

const editor: ToolkitEditorData = {
    name: "Copy of Python",
    note: "",
    held: ["python@1"],
    picks: [
        { pin: "python@1", name: "Python", type: "Tool", source: "Python runtime", commands: ["python"], isTool: true },
        { pin: "search@1", name: "Search", type: "Toolkit", source: "Toolkit", commands: ["rg", "fd"], isTool: false },
        { pin: "jq@1", name: "jq", type: "Tool", source: "Agent image", commands: ["jq"], isTool: true },
    ],
    saveHref: "/actions/create",
    version: 0,
};

const toolEditor: ToolEditorData = {
    steps: [{ key: "media-tools", name: "Media tools", programs: ["ffmpeg", "ffprobe"], source: "Imported" }],
    stepPrograms: { "media-tools": ["ffmpeg", "ffprobe"] },
    probe: "--version",
    saveHref: "/actions/tool",
    toolsHref: "/toolkits/tools",
    archive: { label: "New tool from an archive", dialog: { key: "toolkits.archive" } } as ToolEditorData["archive"],
};

function reviewOf(requested: string, values: Partial<ToolkitEditorReviewData> = {}): ToolkitEditorReviewData {
    return {
        requested,
        key: "copy-of-python",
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
        dialog = await mountOpenedDialog(ToolkitDialog, { mode: "copy", editor });
    });

    afterEach(() => {
        closeOpenedDialog(dialog);
        vi.useRealTimers();
    });

    const find = (selector: string) => document.body.querySelector<HTMLElement>(selector);

    const bring = (values: object) => bringDialogContent(dialog, { mode: "copy", editor, ...values });

    const save = () => find("[data-toolkit-save]") as HTMLButtonElement;

    it("asks once for the review of what is filled in, and saves only what was reviewed", async () => {
        (find('[data-pick="search@1"]') as HTMLButtonElement).click();
        await dialog.vm.$nextTick();
        vi.runAllTimers();

        expect(reload.mock.calls.filter(([options]) => options.only[0] === "dialog.review")).toHaveLength(1);
        expect(reload.mock.calls.at(-1)?.[0].data).toEqual({
            named: "Copy of Python",
            picks: ["python@1", "search@1"],
        });

        await bring({ review: reviewOf("Copy of Python python@1") });

        expect(save().disabled).toBe(true);

        await bring({ review: reviewOf("Copy of Python python@1 search@1") });

        expect(save().disabled).toBe(false);

        save().click();

        expect(post.mock.calls[0].slice(0, 2)).toEqual([
            "/actions/create",
            {
                name: "Copy of Python",
                version: 0,
                contents: ["python@1", "search@1"],
                preview: "fingerprint",
            },
        ]);
    });

    it("says why a toolkit cannot be saved", async () => {
        const refused = reviewOf("Copy of Python python@1", { problem: "Remove one of them.", preview: "" });

        await bring({ review: refused });

        expect(find("[data-toolkit-summary]")?.textContent).toContain(refused.problem);
        expect(save().disabled).toBe(true);
    });

    it("shows no commands of an earlier choice while its review arrives", async () => {
        await bring({ review: reviewOf("Copy of Python python@1 jq@1", { commands: ["jq"] }) });

        expect(find("[data-toolkit-summary]")?.textContent).not.toContain("jq");

        await bring({ review: reviewOf("Copy of Python python@1") });

        expect(find("[data-toolkit-summary]")?.textContent).toContain("python3");
    });

    it("searches by name and command, and keeps what the toolkit holds in sight", async () => {
        const search = find("[data-pick-search] input") ?? find("input[data-pick-search]");

        (search as HTMLInputElement).value = "fd";
        search?.dispatchEvent(new Event("input"));
        await dialog.vm.$nextTick();

        expect(find('[data-pick="search@1"]')).not.toBeNull();
        expect(find('[data-held-pick="python@1"]')).not.toBeNull();
        expect(find('[data-pick="jq@1"]')).toBeNull();
    });

    it("adds a new tool only once the server reviewed it as it is filled in now", async () => {
        await bring({ tool: toolEditor });

        find("[data-new-tool]")?.click();
        await dialog.vm.$nextTick();
        await vi.advanceTimersByTimeAsync(300);

        const requests = reload.mock.calls.filter(([options]) => options.only[0] === "dialog.toolReview");
        const requested = String(requests[0]?.[0].data.draft);
        const ready = { nameProblem: null, commands: [], line: "Gives ffmpeg", hasErrors: false, isReady: true };

        expect(requests).toHaveLength(1);
        expect(find("[data-tool-add]")?.hasAttribute("disabled")).toBe(true);

        await bring({ tool: toolEditor, toolReview: { ...ready, requested: "an older draft" } });
        expect(find("[data-tool-add]")?.hasAttribute("disabled")).toBe(true);

        await bring({ tool: toolEditor, toolReview: { ...ready, requested } });
        expect(find("[data-tool-add]")?.hasAttribute("disabled")).toBe(false);
        expect(find("[data-toolkit-summary]")?.textContent).toContain("Gives ffmpeg");
    });

    it("puts a new tool in the toolkit by the name the server gives it, beside one of the same name", async () => {
        const jq = { name: "jq", type: "Tool", source: "Media tools", commands: ["jq2"], isTool: true };

        await bring({ tool: toolEditor });

        find("[data-new-tool]")?.click();
        await dialog.vm.$nextTick();
        await vi.advanceTimersByTimeAsync(300);

        const requested = String(reload.mock.calls.at(-1)?.[0].data.draft);
        const ready = { nameProblem: null, commands: [], line: "", hasErrors: false, isReady: true, requested };

        await bring({ tool: toolEditor, toolReview: ready });

        find("[data-tool-add]")?.click();
        post.mock.calls.at(-1)?.[2].onSuccess?.({ flash: { created: "jq-2@1" } });

        await bring({ tool: toolEditor, editor: { ...editor, picks: [...editor.picks, { ...jq, pin: "jq-2@1" }] } });

        expect(find("[data-tool-form]")).toBeNull();
        expect(find('[data-held-pick="jq-2@1"]')).not.toBeNull();
        expect(find('[data-held-pick="jq@1"]')).toBeNull();
    });

    it("makes a new tool in the dialog's place and goes back to the toolkit", async () => {
        await bring({ tool: toolEditor });

        find("[data-new-tool]")?.click();
        await dialog.vm.$nextTick();

        expect(find("[data-tool-form]")).not.toBeNull();
        expect(find("[data-toolkit-name]")).toBeNull();

        find("[data-tool-back]")?.click();
        await dialog.vm.$nextTick();

        expect(find("[data-tool-form]")).toBeNull();
        expect(find('[data-held-pick="python@1"]')).not.toBeNull();
    });
});
