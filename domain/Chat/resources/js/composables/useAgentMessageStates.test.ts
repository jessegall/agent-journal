// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, shallowRef } from "vue";
import { expect, it, vi } from "vitest";
import type { AgentMessageStateData } from "@generated/types/chat";

let show: (sent: { inboxId: string; state: AgentMessageStateData | null }) => void = () => undefined;

vi.mock("@inertiajs/vue3", () => ({ http: { onRequest: () => () => undefined } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, take: typeof show) => {
        show = take;
    },
}));

const { useAgentMessageStates } = await import("./useAgentMessageStates");

function stateOf(inboxId: string, label: string): AgentMessageStateData {
    return { inboxId, label, isWorking: true };
}

it("lays a state that comes in over the one it read, and takes it away for agents that do nothing", async () => {
    const read = shallowRef([stateOf("one", "Ada works"), stateOf("two", "Bob works")]);
    const page = mount(
        defineComponent({
            setup() {
                const states = useAgentMessageStates(() => read.value);

                return () => h("p", states.value.map(({ inboxId, label }) => `${inboxId} ${label}`).join(", "));
            },
        }),
    );

    show({ inboxId: "one", state: stateOf("one", "Finished") });
    show({ inboxId: "two", state: null });
    show({ inboxId: "three", state: stateOf("three", "Cleo works") });
    await nextTick();

    expect(page.text()).toBe("one Finished, three Cleo works");
});
