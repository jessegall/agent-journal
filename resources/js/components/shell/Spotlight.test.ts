// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick, ref, shallowRef } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { MenuData, MenuItemData, SearchResultData, SpotlightItemData } from "@/generated/types/all";
import { translate } from "@/shared/translate";

const results = ref<SearchResultData[]>([]);
const words = ref("");
const isLoading = ref(false);
const lines = shallowRef<SpotlightItemData[]>([]);
const menu = shallowRef<MenuData | null>(null);
const visit = vi.fn();
const reload = vi.fn();
const choose = vi.fn();
const reset = vi.fn(() => (words.value = ""));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        props: {
            shell,
            get spotlight() {
                return lines.value;
            },
        },
    }),
    router: { visit, reload: (...given: unknown[]) => reload(...given) },
}));
vi.mock("@/composables/useSearchResults", () => ({
    useSearchResults: () => ({ words, results, isLoading, reset }),
}));
vi.mock("@shared/usePageActions", () => ({ useHostedPageActions: () => ({ choose }) }));
vi.mock("@shared/useFetchedMenu", () => ({
    useFetchedMenu: () => ({ menu, status: ref("ready"), read: vi.fn() }),
}));

const { default: Spotlight } = await import("./Spotlight.vue");
const { useShellOverlays } = await import("@/composables/useShellOverlays");
const { menuHosted } = await import("@shared/testing/pageActionHost");

function item(label: string, items: MenuItemData[] = []): MenuItemData {
    const action = items.length > 0 ? null : { type: "page", page: { label } };

    return { key: label, label, icon: null, action, items, disabledReason: null, dangerous: false } as never;
}

function line(label: string, over: Partial<SpotlightItemData> = {}): SpotlightItemData {
    return { type: "action", place: "Action", item: item(label), words: [], takesWords: false, form: null, ...over };
}

function hit(key: string, title: string): SearchResultData {
    const contextMenu = { mark: `record/${key}` };

    return { key, title, line: null, address: `/${key}`, contextMenu, icon: "todos", sort: "Task" } as never;
}

let mounted: VueWrapper | null = null;

async function open(typed = ""): Promise<void> {
    useShellOverlays().isSearchOpen.value = true;
    mounted = mount(menuHosted(Spotlight), { attachTo: document.body, props: { shell } });
    await type(typed);
}

async function type(typed: string): Promise<void> {
    words.value = typed;
    await nextTick();
    await nextTick();
}

async function press(key: string): Promise<KeyboardEvent> {
    const event = new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true });

    document.body.querySelector("[data-search-input]")?.dispatchEvent(event);
    await nextTick();
    await nextTick();

    return event;
}

function shown(): string[] {
    return Array.from(document.body.querySelectorAll('[role="option"]')).map(
        (option) => option.textContent?.replace(/\s+/g, " ").trim() ?? "",
    );
}

function active(): string {
    return document.body.querySelector('[role="option"][aria-selected="true"]')?.textContent?.trim() ?? "";
}

describe("Spotlight", () => {
    afterEach(() => {
        mounted?.unmount();
        mounted = null;
        useShellOverlays().isSearchOpen.value = false;
        words.value = "";
        results.value = [];
        lines.value = [];
        menu.value = null;
        vi.clearAllMocks();
        document.body.innerHTML = "";
    });

    it("is only its box until something is typed, and asks for its lines once as it opens", async () => {
        useShellOverlays().isSearchOpen.value = false;
        await open();

        expect(document.body.querySelector('[role="listbox"]')).toBeNull();

        useShellOverlays().isSearchOpen.value = false;
        await nextTick();
        useShellOverlays().isSearchOpen.value = true;
        await nextTick();
        await type("new");

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload.mock.calls[0]?.[0]).toMatchObject({ only: ["spotlight"] });
    });

    it("moves with the arrows and runs the chosen line with Enter, closing first", async () => {
        lines.value = [line("New task"), line("New note")];
        await open("new");

        expect(active()).toContain("New task");

        await press("ArrowDown");
        await press("Enter");
        await nextTick();

        expect(useShellOverlays().isSearchOpen.value).toBe(false);
        expect(choose.mock.calls[0]?.[0]).toMatchObject({ label: "New note" });
    });

    it("shows four of a type and the rest once All results is chosen", async () => {
        lines.value = [1, 2, 3, 4, 5].map((number) => line(`Page ${number}`, { type: "page" }));
        await open("page");

        expect(shown()).toHaveLength(5);

        await press("ArrowUp");
        await press("Enter");

        expect(shown()).toHaveLength(5);
        expect(shown().at(-1)).toContain("Page 5");
    });

    it("shows the records with what they are at the right", async () => {
        results.value = [hit("task/1", "#1 Socket")];
        await open("socket");

        expect(shown()).toEqual(["#1 SocketTask"]);

        await press("Enter");

        expect(visit).toHaveBeenCalledWith("/task/1");
    });

    it("asks which in a second step, and Escape goes back to the first", async () => {
        lines.value = [line("Stop agent", { item: item("Stop agent", [item("Ada"), item("Grace")]) })];
        await open("stop");

        await press("Enter");

        expect(shown()).toEqual(["Ada", "Grace"]);
        expect(useShellOverlays().isSearchOpen.value).toBe(true);

        const escape = await press("Escape");

        expect(escape.defaultPrevented).toBe(true);
        expect(useShellOverlays().isSearchOpen.value).toBe(true);
        expect(document.body.querySelector('[role="listbox"]')).toBeNull();
    });

    it("runs a choice of the second step without a form, whatever its place in the list", async () => {
        lines.value = [line("Stop agent", { item: item("Stop agent", [item("Ada"), item("Grace")]) })];
        await open("stop");
        await press("Enter");

        await press("ArrowDown");
        await press("Enter");
        await nextTick();

        expect(choose).toHaveBeenCalledWith({ label: "Grace" }, []);
    });

    it("opens what a record can do with Tab", async () => {
        results.value = [hit("task/1", "#1 Socket")];
        await open("socket");

        menu.value = { groups: [{ items: [item("Delete")] }] } as never;
        const tab = await press("Tab");

        expect(tab.defaultPrevented).toBe(true);
        expect(shown()).toEqual(["Delete"]);
    });

    it("says nothing is found and offers to make something of the typed words", async () => {
        lines.value = [line("New task", { takesWords: true }), line("Help", { type: "page" })];
        await open("birthday cake");

        expect(document.body.textContent).toContain(translate("core.frontend.spotlight.nothing_found"));
        expect(shown()).toEqual(["New task “birthday cake”Action"]);

        await press("Enter");
        await nextTick();

        expect(choose).toHaveBeenCalledOnce();
    });
});
