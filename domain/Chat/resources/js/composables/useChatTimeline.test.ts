// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import type { ReloadOptions } from "@inertiajs/core";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive, ref } from "vue";
import type { ChatScrollScopeData, ChatScrollScopesData } from "@generated/types/chat";
import { provideChatScrollScopes, useChatScrollScope } from "./useChatScrollScopes";

const requests: ReloadOptions[] = vi.hoisted(() => []);
const navigation = new Set<() => void>();
const page = reactive({ url: "/chat/host", props: { chatScrollScopes: undefined as ChatScrollScopesData | undefined } });

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        reload: (options: ReloadOptions) => requests.push(options),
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
    it("retries a failed registration on the next navigation", () => {
        requests.length = 0;
        const Host = defineComponent({
            setup() {
                provideChatScrollScopes();
                useChatScrollScope("main", ref("inbox"));
                return () => h("span");
            },
        });
        const view = mount(Host);
        requests[0].onNetworkError?.(new Error("offline"));
        requests[0].onFinish?.({} as never);
        expect(requests).toHaveLength(1);

        for (const navigate of navigation) navigate();
        expect(requests).toHaveLength(2);
        expect(requests[1].data).toEqual(requests[0].data);
        view.unmount();
    });

    it("coalesces mounts into one snapshot and ignores the earlier answer", async () => {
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

        expect(requests).toHaveLength(1);
        answer(requests[0], [scope("main", "old")]);
        await nextTick();
        expect(view.find('[data-scope="chatHistory_old"]').exists()).toBe(false);

        expect((requests[1].data as Record<string, unknown> | undefined)?.slots).toEqual([
            { slot: "main", binding: undefined, record: undefined, token: undefined }, { slot: "beside", binding: undefined, record: undefined, token: undefined },
        ]);
        answer(requests[1], [scope("main", "main"), scope("beside", "beside")]);
        await nextTick();
        expect(view.findAll("[data-scope]").map((item) => item.attributes("data-scope")))
            .toEqual(["chatHistory_main", "chatHistory_beside"]);

        beside.value = false;
        await nextTick();
        expect((requests[2].data as Record<string, unknown> | undefined)?.slots).toEqual([{ slot: "main", binding: undefined, record: undefined, token: "token-main" }]);
        expect(view.find('[data-scope="chatHistory_beside"]').exists()).toBe(false);
        view.unmount();
    });
});
