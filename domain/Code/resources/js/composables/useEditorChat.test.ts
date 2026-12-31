// @vitest-environment happy-dom
import { beforeEach, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { CodeChatData, CodeChatPlaceData } from "@generated/types/code";

const post = vi.fn();
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (options: object) => reload(options) },
    useForm: (fields: { inbox: string }) => {
        const form = { ...fields, post: (href: string, options: object) => post(href, { inbox: form.inbox }, options) };

        return form;
    },
}));

const { useEditorChat } = await import("./useEditorChat");

const nora: CodeChatData = { inboxId: "a", label: "Shop", agentName: "Nora Vale" };
const UNCHOSEN: CodeChatPlaceData = {
    chosen: null,
    chooseHref: "/choose",
    sendHref: "/send",
    sharedIds: [],
    newChatHref: "/chats/new",
};
const state = reactive<{ place: CodeChatPlaceData }>({ place: UNCHOSEN });

beforeEach(() => {
    vi.clearAllMocks();
    state.place = UNCHOSEN;
});

it("does work that needs a chat at once when one is chosen", () => {
    state.place = { ...state.place, chosen: nora };

    const chats = useEditorChat(() => state.place);
    const work = vi.fn();

    chats.withChat(work);

    expect(work).toHaveBeenCalledExactlyOnceWith(nora);
    expect(chats.isChoosing.value).toBe(false);
});

it("asks for the chat first and then does the waiting work, so nothing is pressed twice", () => {
    const chats = useEditorChat(() => state.place);
    const work = vi.fn();

    chats.withChat(work);

    expect(chats.isChoosing.value).toBe(true);
    expect(work).not.toHaveBeenCalled();

    chats.choose("a");

    expect(post).toHaveBeenCalledExactlyOnceWith("/choose", { inbox: "a" }, expect.anything());

    state.place = { ...state.place, chosen: nora };
    post.mock.calls[0][2].onSuccess();

    expect(work).toHaveBeenCalledExactlyOnceWith(nora);
});

it("drops the waiting work when the chat is changed from the top", () => {
    const chats = useEditorChat(() => state.place);
    const work = vi.fn();

    chats.withChat(work);
    chats.change();
    chats.choose("a");
    state.place = { ...state.place, chosen: nora };
    post.mock.calls[0][2].onSuccess();

    expect(work).not.toHaveBeenCalled();
});

it("says in the address that another chat was chosen than the one the editor was opened from", () => {
    state.place = { ...state.place, chosen: nora };

    const chats = useEditorChat(() => state.place);

    chats.choose("b");
    post.mock.calls[0][2].onSuccess();

    expect(reload).toHaveBeenCalledExactlyOnceWith(
        expect.objectContaining({ data: { chat: "chosen" }, only: ["chatPlace", "place"] }),
    );
});
