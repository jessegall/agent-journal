// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive, ref } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { ChatScrollScopeData } from "@generated/types/chat";
import type { DockPageData } from "@generated/types/chat";
import DockStack from "./DockStack.vue";

const fetchNext = vi.hoisted(() => vi.fn());
const read = vi.hoisted(() => vi.fn());
const answer = ref<DockPageData>();
const page = reactive({ props: { viewer: { id: "viewer" }, selectedProject: "project" }, scrollProps: { dockCards_test: {} } });

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    useProp: () => ({ value: answer }),
    useRemember: (initial: object) => ref(initial),
    router: { reload: read, on: () => () => undefined },
    InfiniteScroll: {
        setup: () => ({ fetchNext }),
        template: '<div><slot /><slot name="next" :fetch="fetchNext" :has-more="true" :loading="false" /></div>',
    },
}));

vi.mock("./DockCard.vue", () => ({ default: { template: "<div />" } }));

const scope: ChatScrollScopeData = {
    slot: "main", inboxId: "inbox", binding: null, record: null, token: "occurrence",
    history: "chatHistory_test", before: "chatBefore_test", review: "chatReview_test",
    dock: "dockCards_test", dockAfter: "dockAfter_test",
};

describe("DockStack", () => {
    it("allows native continuation when a bounded scan returns no visible cards", async () => {
        answer.value = { cards: [], more: "edge", hasMore: true, status: "ready", scope: scope.dock };
        const dock = mount(DockStack, { props: { scope, refreshOn: {}, hostProp: "chat" } });

        expect(read).toHaveBeenCalledWith(expect.objectContaining({
            only: [scope.dock], reset: [scope.dock], data: { occurrence: scope.token },
        }));
        await dock.get("button").trigger("click");

        expect(fetchNext).toHaveBeenCalledOnce();
        expect(dock.find("section").exists()).toBe(false);
        dock.unmount();
    });
});
