// @vitest-environment happy-dom
import type { ReloadOptions } from "@inertiajs/core";
import { mount } from "@vue/test-utils";
import { reactive, ref } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { AgentPageData } from "@generated/types/chat";
import { useAgentChoices } from "./useAgentChoices";

const reads: ReloadOptions[] = vi.hoisted(() => []);
const page = reactive({ scrollProps: { agentChoices: {} } });
const reply = ref<AgentPageData>();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    useProp: () => ({ value: reply }),
    router: {
        reload: (options: ReloadOptions) => {
            reads.push(options);
            options.onStart?.({} as never);
            options.onCancelToken?.({ cancel: () => options.onFinish?.({} as never) });
        },
        on: () => () => undefined,
    },
}));
vi.mock("@shared/appContext", () => ({ useAppContext: () => ({ viewer: ref({ id: "owner" }) }) }));
vi.mock("@shared/retainedPages", () => ({ onReconnected: () => undefined }));

describe("agent choices", () => {
    it("gates the old answer after a search change and starts each search with a native reset", () => {
        reads.length = 0;
        const open = ref(false);
        const filters = ref({ search: "", filter: "all", showsRetired: false });
        const view = mount({
            setup: () => useAgentChoices(open, filters),
            template: "<div />",
        });

        expect(reads).toHaveLength(0);
        open.value = true;
        const oldId = Number((reads[0].data as Record<string, unknown> | undefined)?.requestId);
        filters.value = { ...filters.value, search: "planner" };
        const currentId = Number((reads[1].data as Record<string, unknown> | undefined)?.requestId);
        expect(reads[1]).toMatchObject({
            only: ["agentChoices"], reset: ["agentChoices"], preserveUrl: true,
            data: { choiceSearch: "planner" },
        });

        reply.value = {
            agents: [], status: "ready", requestId: oldId,
            scope: { viewer: "user:owner", search: "", filter: "all", showsRetired: false },
        };
        expect(view.vm.ready).toBe(false);

        reply.value = {
            agents: [], status: "ready", requestId: currentId,
            scope: { viewer: "user:owner", ...filters.value },
        };
        expect(view.vm.ready).toBe(true);
        open.value = false;
        expect(view.vm.ready).toBe(false);
        view.unmount();
    });
});
