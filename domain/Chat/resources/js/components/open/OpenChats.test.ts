// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive<{ url: string; props: Record<string, unknown> }>({ url: "/tasks", props: {} });
let isPhone = false;

vi.mock("@inertiajs/vue3", async (load) => ({ ...(await load<object>()), usePage: () => page }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: () => undefined }));
vi.mock("./OpenChatWindow.vue", () => ({
    __esModule: true,
    default: { props: ["chatKey", "order", "isOnPhone"], template: `<div data-window>{{ chatKey }}:{{ order }}</div>` },
}));
vi.mock("./OpenChatTabs.vue", () => ({
    default: { props: ["chatKeys"], template: `<div data-tabs>{{ chatKeys.join() }}</div>` },
}));
vi.mock("./ChatChooser.vue", () => ({ __esModule: true, default: { template: "<div data-chooser />" } }));

const { default: OpenChats } = await import("./OpenChats.vue");
const { useOpenChats } = await import("../../composables/useOpenChats");
const { windows, isChooserOpen, open, minimise, close } = useOpenChats();

let shown: VueWrapper;

async function show(): Promise<void> {
    shown = mount(OpenChats);
    await flushPromises();
    await nextTick();
}

function windowTexts(): string[] {
    return shown.findAll("[data-window]").map((window) => window.text());
}

beforeEach(() => {
    isPhone = false;
    page.props = {};
    window.matchMedia = (() => ({
        matches: isPhone,
        addEventListener: () => undefined,
        removeEventListener: () => undefined,
    })) as never;
});

afterEach(() => {
    shown.unmount();
    windows.value.map(({ key }) => key).forEach((key) => close(key));
    isChooserOpen.value = false;
});

it("shows the windows in the order they came to the front, and the minimised ones as tabs", async () => {
    ["a", "b", "c"].forEach((key) => open(key));
    open("a");
    minimise("b");
    await show();

    expect(windowTexts()).toEqual(["a:2", "c:1"]);
    expect(shown.get("[data-tabs]").text()).toBe("b");
});

it("hides the window of the chat whose page it is, and brings it back on the next page", async () => {
    open("a");
    page.props = { conversation: { key: "a" } };
    await show();
    expect(windowTexts()).toEqual([]);

    page.props = {};
    await flushPromises();
    expect(windowTexts()).toEqual(["a:1"]);
});

it("shows one chat at a time on a phone, and keeps the height of the minimised ones free", async () => {
    isPhone = true;
    ["a", "b"].forEach((key) => open(key));
    await show();

    expect(windowTexts()).toHaveLength(1);
    expect(windowTexts()[0]).toMatch(/^b/);
    expect(shown.find("[data-tabs]").exists()).toBe(false);

    minimise("b");
    await nextTick();
    await nextTick();
    expect(windowTexts()).toEqual([]);
    expect(shown.get("[data-tabs]").text()).toBe("a,b");
    expect(document.documentElement.style.getPropertyValue("--open-chats-height")).toBe("68px");
});

it("opens the list with Control and J", async () => {
    await show();
    window.dispatchEvent(new KeyboardEvent("keydown", { key: "j", ctrlKey: true, metaKey: true }));
    await flushPromises();

    expect(shown.find("[data-chooser]").exists()).toBe(true);
});
