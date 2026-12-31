// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const visit = vi.fn();
const posted: (() => void)[] = [];
const reloaded: (() => void)[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { visit },
    useForm: () => ({
        transform() {
            return this;
        },
        post: (_href: string, options: { onSuccess: () => void }) => posted.push(options.onSuccess),
    }),
}));

vi.mock("@domain/chat/exports/useWaitingPage", () => ({ useWaitingPage: () => undefined }));
vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ close: vi.fn() }) }));
vi.mock("@shared/useHostValues", () => ({
    useHostValues: () => ({ reload: (options: { onSuccess: () => void }) => reloaded.push(options.onSuccess) }),
}));

const { default: LocalChatStart } = await import("./LocalChatStart.vue");

const earlier = {
    canConnect: true,
    createHref: "/setup/local",
    connectingHref: "/projects",
    startedChatHref: "/chats/earlier",
    command: null,
    expiresAt: null,
    renewal: null,
    linked: null,
    words: {},
} as never;

describe("LocalChatStart", () => {
    it("does not go to the chat of an earlier project when it starts anew", async () => {
        const view = mount(LocalChatStart, { props: { section: earlier, line: "", startsAnew: true } });

        posted[0]();
        await flushPromises();
        expect(visit).not.toHaveBeenCalled();

        await view.setProps({ section: { ...(earlier as object), startedChatHref: null } as never });
        reloaded[0]();
        await view.setProps({ section: { ...(earlier as object), startedChatHref: "/chats/new-one" } as never });

        expect(visit).toHaveBeenCalledWith("/chats/new-one");
    });
});
