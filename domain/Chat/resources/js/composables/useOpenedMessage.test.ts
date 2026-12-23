// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, reactive, ref } from "vue";

const page = reactive({ url: "" });

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

const { useOpenedMessage } = await import("./useOpenedMessage");

const seen: string[] = [];
let opened: ReturnType<typeof useOpenedMessage>;
let ids = ref<string[]>([]);

enableAutoUnmount(afterEach);

beforeEach(() => {
    seen.length = 0;
    ids = ref(["m1", "m2"]);
    Element.prototype.scrollIntoView = function (this: HTMLElement): void {
        seen.push(this.dataset.messageId!);
    };
});

async function openAt(url: string): Promise<void> {
    page.url = url;
    mount(
        defineComponent({
            setup() {
                const list = ref<HTMLElement | null>(null);
                opened = useOpenedMessage(list, () => ids.value);

                return () =>
                    h(
                        "div",
                        { ref: list },
                        ids.value.map((id) => h("p", { "data-message-id": id })),
                    );
            },
        }),
        { attachTo: document.body },
    );
    await flushPromises();
}

it("stands at the message the address names and lights it", async () => {
    await openAt("/chats/1/agent-messages/2?at=m2");

    expect(seen.at(-1)).toBe("m2");
    expect(opened.litId.value).toBe("m2");
});

it("goes to the next message when another card is pressed", async () => {
    await openAt("/chats/1/agent-messages/2?at=m2");

    page.url = "/chats/1/agent-messages/2?at=m1";
    await flushPromises();

    expect(seen.at(-1)).toBe("m1");
    expect(opened.litId.value).toBe("m1");
});

it("waits for the message and does not move again for what is added later", async () => {
    await openAt("/chats/1/agent-messages/2?at=m3");
    expect(seen).toEqual([]);

    ids.value = [...ids.value, "m3"];
    await flushPromises();
    expect(seen.at(-1)).toBe("m3");

    const before = seen.length;
    ids.value = [...ids.value, "m4"];
    await flushPromises();
    expect(seen).toHaveLength(before);
});

it("leaves a panel without a named message as it is", async () => {
    await openAt("/chats/1/agent-messages/2");

    expect(seen).toEqual([]);
    expect(opened.litId.value).toBeNull();
});
