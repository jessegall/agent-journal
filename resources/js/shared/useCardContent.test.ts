// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick, reactive, ref } from "vue";

const page = reactive<{ props: { cardContents?: Record<string, unknown> }; url: string }>({
    props: {},
    url: "/chats/1",
});
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router: { reload, replaceProp: vi.fn() } }));

const { useCardContent } = await import("./useCardContent");

function drawCard(isOpen = ref(true)) {
    return mount({
        setup: () => {
            useCardContent(
                "agents",
                () => isOpen.value,
                () => "/chats/1/agents",
            );

            return () => null;
        },
    });
}

beforeEach(() => {
    reload.mockClear();
    page.props = {};
    page.url = "/chats/1";
});

it("reads an open card again when a visit to a record beside the page brings a page without it", async () => {
    const card = drawCard();

    page.props = { cardContents: { agents: {} } };
    await nextTick();

    expect(reload).toHaveBeenCalledOnce();

    page.props = {};
    page.url = "/chats/1/tasks/2";
    await nextTick();

    expect(reload).toHaveBeenCalledTimes(2);
    card.unmount();
});

it("reads an open card again when the page changes before its content came", async () => {
    const card = drawCard();

    page.url = "/chats/1/tasks/2";
    await nextTick();

    expect(reload).toHaveBeenCalledTimes(2);
    card.unmount();
});

it("leaves a closed card alone when the page changes", async () => {
    const card = drawCard(ref(false));

    page.url = "/chats/1/tasks/2";
    await nextTick();

    expect(reload).not.toHaveBeenCalled();
    card.unmount();
});
