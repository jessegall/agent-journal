// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { MarkDialogData } from "@generated/types/chat";

type ReloadOptions = {
    only: string[];
    data: Record<string, string>;
    preserveUrl: boolean;
    onSuccess: () => void;
    onFinish: () => void;
};

const reload = vi.fn<(options: ReloadOptions) => void>();
const replaceProp = vi.fn<(name: string, change: (value: unknown) => unknown) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: ReloadOptions) => reload(options),
        replaceProp: (name: string, change: (value: unknown) => unknown) => replaceProp(name, change),
        on: () => () => undefined,
    },
    usePage: () => ({ url: "/chats/01JCCCCCCCCCCCCCCCCCCCCCCC", props: {} }),
}));

const { default: ChatMarkDialog } = await import("./ChatMarkDialog.vue");

const mark = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "mark" as const,
    contextMenu: { mark: "chat.mark/01JAAAAAAAAAAAAAAAAAAAAAAA" },
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    author: {
        name: "Ada",
        initials: "A",
        mark: { label: "Claude", markUrl: "/marks/claude.svg", hasBrandColours: true as const },
    },
    isByViewer: false,
    text: "Saved memory",
    html: "Saved memory",
    at: "2026-12-11T15:00:07+00:00",
    icon: "bulb" as const,
    details: [{ label: "About", value: "7" }],
    replyTo: null,
    delivery: { state: "read" as const, label: "Read", isRead: true },
    attachments: [],
    card: null,
    position: "2026-12-11T15:00:07.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    reactions: [],
    isBoundary: false,
    textBlocks: [],
};

function detailOf(id: string, given: Partial<MarkDialogData> = {}): MarkDialogData {
    return {
        id,
        facts: [{ label: "About", value: "7" }],
        component: null,
        content: null,
        action: null,
        isRunning: false,
        status: "",
        ...given,
    };
}

/** The options of the newest read. */
function lastRead(): ReloadOptions {
    const options = reload.mock.calls.at(-1)?.[0];

    if (options === undefined) throw new Error("Nothing was read.");

    return options;
}

afterEach(() => {
    reload.mockClear();
    replaceProp.mockClear();
    vi.useRealTimers();
});

describe("ChatMarkDialog", () => {
    it("reads the one mark it opens, keeping the address, and shows its time to the second and its facts", async () => {
        const dialog = mount(ChatMarkDialog, {
            props: { mark, detail: detailOf(mark.id), revision: 0 },
            attachTo: document.body,
        });

        expect(lastRead()).toMatchObject({ only: ["markDialog"], data: { record: mark.id }, preserveUrl: true });

        lastRead().onSuccess();
        await nextTick();

        const time = document.querySelector("[data-chat-mark-time]")?.textContent ?? "";
        expect(time).toBe(new Date(mark.at).toLocaleString(undefined, { dateStyle: "medium", timeStyle: "medium" }));
        expect(document.querySelector("[data-chat-mark-detail]")?.textContent).toContain("7");

        dialog.unmount();
    });

    it("shows nothing of a reply that belongs to another mark", async () => {
        const dialog = mount(ChatMarkDialog, {
            props: { mark, detail: detailOf("01JZZZZZZZZZZZZZZZZZZZZZZZ"), revision: 0 },
            attachTo: document.body,
        });

        lastRead().onSuccess();
        await nextTick();

        expect(document.querySelector("[data-chat-mark-dialog]")).toBeNull();

        dialog.unmount();
    });

    it("reads again when the chat changes, and shows the status of what is still running", async () => {
        const running = detailOf(mark.id, { isRunning: true, status: "Running" });
        const dialog = mount(ChatMarkDialog, {
            props: { mark, detail: running, revision: 0 },
            attachTo: document.body,
        });

        lastRead().onSuccess();
        lastRead().onFinish();
        await nextTick();
        reload.mockClear();

        await dialog.setProps({ revision: 1 });

        expect(reload).toHaveBeenCalledTimes(1);
        expect(document.querySelector("[data-chat-mark-status]")?.textContent).toContain("Running");

        dialog.unmount();
    });

    it("forgets what it read of the mark when it closes", () => {
        const dialog = mount(ChatMarkDialog, {
            props: { mark, detail: detailOf(mark.id), revision: 0 },
            attachTo: document.body,
        });

        dialog.unmount();

        const change = replaceProp.mock.calls.at(-1)?.[1];
        expect(replaceProp.mock.calls.at(-1)?.[0]).toBe("markDialog");
        expect(change?.(detailOf(mark.id))).toBeNull();
        expect(change?.(detailOf("01JZZZZZZZZZZZZZZZZZZZZZZZ"))).not.toBeNull();
    });
});
