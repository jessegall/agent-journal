// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import type { ReloadOptions } from "@inertiajs/core";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive, ref } from "vue";
import type { ChatScrollScopeData, ChatScrollScopesData } from "@generated/types/chat";
import type { ChatConversation } from "./useChatWindow";
import { provideChatScrollScopes, useChatScrollScope } from "./useChatScrollScopes";
import { useChatTimeline } from "./useChatTimeline";

const requests: ReloadOptions[] = vi.hoisted(() => []);
const navigation = new Set<() => void>();
const page = reactive({ url: "/chat/host", props: { chatScrollScopes: undefined as ChatScrollScopesData | undefined } });

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        reload: (options: ReloadOptions) => requests.push(options),
        restore: () => undefined,
        remember: () => undefined,
        on: (_name: string, handler: () => void) => {
            navigation.add(handler);
            return () => navigation.delete(handler);
        },
    },
}));
vi.mock("@shared/protectedView", () => ({ protectedViewGeneration: ref(0) }));

function scope(slot: string, key: string): ChatScrollScopeData {
    return {
        slot, inboxId: "inbox", binding: null, record: null, token: "token-" + key,
        history: "chatHistory_" + key, review: "chatReview_" + key,
        before: "chatBefore_" + key, dock: "dockCards_" + key, dockAfter: "dockAfter_" + key,
    };
}

function answer(request: ReloadOptions, scopes: ChatScrollScopeData[]): void {
    page.props.chatScrollScopes = { registration: Number((request.data as Record<string, unknown> | undefined)?.registration), scopes, terminals: [] };
    request.onSuccess?.(page as never);
    request.onFinish?.({} as never);
}

describe("chat scroll registration", () => {
    it("retries a failed registration on the next navigation", async () => {
        requests.length = 0;
        const Host = defineComponent({
            setup() {
                provideChatScrollScopes();
                useChatScrollScope("main", ref("inbox"));
                return () => h("span");
            },
        });
        const view = mount(Host);
        await nextTick();
        requests[0].onNetworkError?.(new Error("offline"));
        requests[0].onFinish?.({} as never);
        expect(requests).toHaveLength(1);

        for (const navigate of navigation) navigate();
        expect(requests).toHaveLength(2);
        expect(requests[1].data).toEqual(requests[0].data);
        view.unmount();
    });

    it("registers the scroll scopes mounted together in one request", async () => {
        requests.length = 0;
        const beside = ref(true);
        const Pane = defineComponent({
            props: { slotName: { type: String, required: true } },
            setup(props) {
                const shown = useChatScrollScope(props.slotName, ref("inbox"));
                return () => h("span", { "data-scope": shown.scope.value?.history });
            },
        });
        const Host = defineComponent({
            setup() {
                provideChatScrollScopes();
                return () => [h(Pane, { key: "main", slotName: "main" }),
                    beside.value ? h(Pane, { key: "beside", slotName: "beside" }) : null];
            },
        });
        const view = mount(Host);

        await nextTick();
        expect(requests).toHaveLength(1);
        expect(requests[0].data).toMatchObject({ slots: [{ slot: "main" }, { slot: "beside" }] });
        window.dispatchEvent(new PageTransitionEvent("pageshow", { persisted: false }));
        answer(requests[0], [scope("main", "main"), scope("beside", "beside")]);
        await nextTick();
        expect(requests).toHaveLength(1);
        expect(view.findAll("[data-scope]").map((item) => item.attributes("data-scope")))
            .toEqual(["chatHistory_main", "chatHistory_beside"]);

        beside.value = false;
        await nextTick();
        await nextTick();
        expect((requests[1].data as Record<string, unknown> | undefined)?.slots).toEqual([{ slot: "main", binding: undefined, record: undefined, token: "token-main" }]);
        expect(view.find('[data-scope="chatHistory_beside"]').exists()).toBe(false);
        view.unmount();
    });
});

describe("chat timeline", () => {
    it("reads again on a live change of the chat's messages, never on a send's own receipt", async () => {
        requests.length = 0;
        const changes = ref(0);
        const conversation = ref({ inboxId: "inbox" } as ChatConversation);
        let receipts = ref<string[]>([]);
        const Host = defineComponent({
            setup() {
                provideChatScrollScopes();
                const timeline = useChatTimeline(conversation, "main", () => undefined, () => undefined,
                    () => undefined, () => undefined, changes);
                receipts = timeline.receiptIds;
                return () => h("span");
            },
        });
        const view = mount(Host);
        await nextTick();
        answer(requests[0], [scope("main", "main")]);
        await nextTick();
        requests.slice(1).forEach((request) => request.onFinish?.({} as never));
        const afterOpen = requests.length;

        receipts.value = ["message-1"];
        await nextTick();
        const afterReceipt = requests.length;
        changes.value++;
        await nextTick();

        expect([afterReceipt - afterOpen, requests.length - afterReceipt]).toEqual([0, 1]);
        expect(requests.at(-1)?.only).toEqual(["chatHistory_main"]);
        view.unmount();
    });
});
