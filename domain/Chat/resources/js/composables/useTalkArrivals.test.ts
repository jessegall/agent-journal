// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import type { TalkMessageData } from "@generated/types/chat";

type Shown = { agentId: string; message?: TalkMessageData };

let show: (shown: Shown) => void;
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { reload }, http: { onRequest: () => () => undefined } }));

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (shown: Shown) => void) => (show = listener),
}));

const { useTalkArrivals } = await import("./useTalkArrivals");

function lineOf(id: string): TalkMessageData {
    return { id } as TalkMessageData;
}

it("adds the lines that come for its agent without asking for the talk again", async () => {
    const read = [lineOf("1")];
    const shown = mount(
        defineComponent({
            setup() {
                const talk = useTalkArrivals(
                    () => "ada",
                    () => read,
                );

                return () => h("p", talk.value.map(({ id }) => id).join(", "));
            },
        }),
    );

    show({ agentId: "bob", message: lineOf("2") });
    show({ agentId: "ada", message: lineOf("3") });
    show({ agentId: "ada", message: lineOf("1") });
    await nextTick();

    expect(shown.text()).toBe("1, 3");
    expect(reload).not.toHaveBeenCalled();

    show({ agentId: "ada" });

    expect(reload).toHaveBeenCalledOnce();
});
