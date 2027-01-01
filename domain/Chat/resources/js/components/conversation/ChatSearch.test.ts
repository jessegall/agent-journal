// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page, router: { reload, on: () => () => undefined } }));

const { default: ChatSearch } = await import("./ChatSearch.vue");
const { useFullScreen } = await import("@shared/fullScreen");

const APPLE = "Mozilla/5.0 (Macintosh; Intel Mac OS X)";
const OTHER = "Mozilla/5.0 (Windows NT 10.0)";

const hits = (words: string, ids: string[]) => ({
    words,
    hits: ids.map((id) => ({ id, writer: "Ada" })),
    isCut: false,
});

function pressKeys(held: "metaKey" | "ctrlKey"): boolean {
    const event = new KeyboardEvent("keydown", { key: "f", [held]: true, cancelable: true });

    window.dispatchEvent(event);

    return event.defaultPrevented;
}

async function searchFor(view: ReturnType<typeof mount>, words: string): Promise<void> {
    await view.get("input").setValue(words);
    await view.get("input").trigger("keydown", { key: "Enter" });
}

describe("the search in the chat", () => {
    const showMessage = vi.fn();
    let view: ReturnType<typeof mount>;

    beforeEach(() => {
        vi.spyOn(navigator, "userAgent", "get").mockReturnValue(APPLE);
        view = mount(ChatSearch, { attachTo: document.body, props: { showMessage } });
    });

    afterEach(() => {
        view.unmount();
        page.props = {};
        document.body.innerHTML = "";
        vi.restoreAllMocks();
        reload.mockReset();
        showMessage.mockReset();
    });

    it("opens with Command on an Apple computer and leaves a second press to the browser", async () => {
        expect(pressKeys("ctrlKey")).toBe(false);
        expect(pressKeys("metaKey")).toBe(true);

        await nextTick();

        expect(view.find("[data-chat-search]").exists()).toBe(true);
        expect(pressKeys("metaKey")).toBe(false);
    });

    it("closes at Escape from anywhere in full screen, and only the next one ends full screen", async () => {
        const { isFullScreen, enterFullScreen } = useFullScreen();
        pressKeys("metaKey");
        await nextTick();
        enterFullScreen();
        await nextTick();
        const press = () => document.body.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));

        press();
        await nextTick();
        expect(view.find("[data-chat-search]").exists()).toBe(false);
        expect(isFullScreen.value).toBe(true);

        press();
        expect(isFullScreen.value).toBe(false);
    });

    it("opens with Control elsewhere", async () => {
        vi.spyOn(navigator, "userAgent", "get").mockReturnValue(OTHER);

        expect(pressKeys("metaKey")).toBe(false);
        expect(pressKeys("ctrlKey")).toBe(true);

        await nextTick();

        expect(view.find("[data-chat-search]").exists()).toBe(true);
    });

    it("shows the newest result, also one the page does not hold yet, and steps to the older one", async () => {
        pressKeys("metaKey");
        await nextTick();
        await searchFor(view, "stock");

        expect(reload.mock.calls[0][0]).toMatchObject({ only: ["messageSearch"], data: { find: "stock" } });

        page.props.messageSearch = hits("stock", ["new", "old"]);
        reload.mock.calls[0][0].onSuccess();
        await nextTick();

        expect(showMessage).toHaveBeenLastCalledWith("new");
        expect(view.get("[data-chat-search-count]").text()).toBe("1 of 2");

        await view.get("input").trigger("keydown", { key: "Enter" });

        expect(showMessage).toHaveBeenLastCalledWith("old");

        await view.get("input").trigger("keydown", { key: "Enter", shiftKey: true });

        expect(showMessage).toHaveBeenLastCalledWith("new");
    });

    it("leaves an older answer that comes late out", async () => {
        pressKeys("metaKey");
        await nextTick();
        await searchFor(view, "stock");
        await searchFor(view, "garden");

        page.props.messageSearch = hits("stock", ["old"]);
        await nextTick();

        expect(view.get("[data-chat-search-count]").text()).toBe("");

        page.props.messageSearch = hits("garden", []);
        await nextTick();

        expect(view.get("[data-chat-search-count]").text()).toBe("No results");
    });

    it("closes on Escape and says so", async () => {
        pressKeys("metaKey");
        await nextTick();
        await view.get("input").trigger("keydown", { key: "Escape" });

        expect(view.find("[data-chat-search]").exists()).toBe(false);
        expect(view.emitted("closed")).toHaveLength(1);
    });
});
