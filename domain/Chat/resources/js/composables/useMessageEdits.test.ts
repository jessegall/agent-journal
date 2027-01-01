// @vitest-environment happy-dom
import { effectScope, ref } from "vue";
import { expect, it, vi } from "vitest";

type Post = { onNetworkError: () => void; onHttpException: () => boolean };

const posts: Post[] = [];
const toasts: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: () => ({ post: (_url: string, options: Post) => posts.push(options) }),
}));
vi.mock("@shared/toasts", () => ({ showToast: (_text: string, tone: string) => toasts.push(tone) }));
vi.mock("../conversationHost", () => ({
    useConversationHost: () => ({ isWindow: false, nameOf: (name: string) => name }),
}));

const { useMessageEdits } = await import("./useMessageEdits");

const entry = { id: "m1", text: "Old words", isEdited: false };

function change(): { body: ReturnType<typeof ref<string>>; edits: ReturnType<typeof useMessageEdits> } {
    const body = ref("A draft");
    const edits = effectScope().run(() =>
        useMessageEdits({
            changeHref: () => "/change",
            entries: () => [entry as never],
            changeMessage: vi.fn(),
            body,
            focus: vi.fn(),
            queue: {
                sendingEntry: () => undefined,
                lastUnsent: () => undefined,
                changeUnsent: vi.fn(),
                resume: vi.fn(),
            },
        }),
    )!;

    edits.startEdit(entry as never);
    body.value = "New words";
    edits.saveChange();

    return { body, edits };
}

it("says that a change did not arrive, and keeps the new words in the box", () => {
    const { body, edits } = change();

    expect(body.value).toBe("A draft");

    posts.at(-1)!.onNetworkError();

    expect(toasts).toEqual(["danger"]);
    expect(body.value).toBe("New words");
    expect(edits.isEditing.value).toBe(true);

    edits.endEdit();

    expect(body.value).toBe("A draft");
    expect(posts.at(-1)!.onHttpException()).toBe(false);
});
