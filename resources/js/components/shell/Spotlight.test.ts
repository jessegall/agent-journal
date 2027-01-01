// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { computed, nextTick, ref, shallowRef } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type {
    MenuData,
    MenuItemData,
    SearchFoundData,
    SearchOfferData,
    SearchResultData,
    SpotlightItemData,
} from "@/generated/types/all";
import type { SearchFilterState } from "@/composables/useSpotlightSearch";
import { translate } from "@/shared/translate";

const results = ref<SearchResultData[]>([]);
const texts = ref<SearchFoundData[]>([]);
const offers = ref<SearchOfferData[]>([]);
const filters = ref<SearchFilterState>({ chat: null, match: "phrase", writer: null, date: null });
const words = ref("");
const isLoading = ref(false);
const readMore = vi.fn();
const lines = shallowRef<SpotlightItemData[]>([]);
const menu = shallowRef<MenuData | null>(null);
const visit = vi.fn();
const reload = vi.fn();
const choose = vi.fn();
const reset = vi.fn(() => {
    words.value = "";
    filters.value = { chat: null, match: "phrase", writer: null, date: null };
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        props: {
            shell,
            get spotlight() {
                return lines.value;
            },
            searchChats: [{ value: "inbox:1", label: "Invoices", agent: "Nell", mark: null, isOpen: false }],
            searchWriters: [
                { value: "a1", name: "Robin Vale", chat: null, mark: null, isViewer: true, isAgent: false },
            ],
        },
    }),
    router: { visit, reload: (...given: unknown[]) => reload(...given) },
}));
vi.mock("@/composables/useSpotlightSearch", async (original) => ({
    ...(await original<object>()),
    useSpotlightSearch: () => ({
        words,
        filters,
        search: computed(() => ({
            lines: results.value,
            found: texts.value,
            count: results.value.length + texts.value.length,
            isCountCapped: false,
            hasMore: false,
            offers: offers.value,
        })),
        isAnswered: ref(true),
        isLoading,
        isNarrowed: computed(() => {
            const { chat, match, writer, date } = filters.value;

            return chat !== null || match !== "phrase" || writer !== null || date !== null;
        }),
        isTooShort: ref(false),
        readMore,
        reset,
    }),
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

function found(number: number): SearchFoundData {
    const words = ["socket"];
    const address = `/chats/talk?message=${number}`;

    return {
        key: `inbox:1:${number}`,
        address,
        place: "Talk",
        placeIcon: "speech",
        writer: { name: "Ada", mark: null },
        writtenAt: "2026-12-11T10:00:00+00:00",
        sentence: `Sentence ${number}`,
        words,
        contextMenu: null,
    } as never;
}

function focused(): string {
    return document.activeElement?.getAttribute("data-filter") ?? "";
}

function filterButtons(): string[] {
    return Array.from(document.body.querySelectorAll("[data-filter]")).map(
        (button) => button.getAttribute("data-filter") ?? "",
    );
}

async function pressOn(key: string): Promise<KeyboardEvent> {
    const event = new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true });

    document.activeElement?.dispatchEvent(event);
    await nextTick();
    await nextTick();

    return event;
}

async function press(key: string, over: KeyboardEventInit = {}): Promise<KeyboardEvent> {
    const event = new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true, ...over });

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
        texts.value = [];
        offers.value = [];
        filters.value = { chat: null, match: "phrase", writer: null, date: null };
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

    it("lists the pages and actions first, then the records, four of a type", async () => {
        lines.value = [
            line("Invoices", { type: "page", place: "Page" }),
            line("New invoice"),
            line("Invoice settings", { type: "page", place: "Page" }),
        ];
        results.value = [
            hit("task/1", "#1 Invoice"),
            hit("task/2", "#2 Invoice"),
            { ...hit("doc/1", "Invoices"), sort: "Document" },
        ];
        await open("invoice");

        expect(shown()).toEqual([
            "InvoicesPage",
            "Invoice settingsPage",
            "New invoiceAction",
            "#1 InvoiceTask",
            "#2 InvoiceTask",
            "InvoicesDocument",
        ]);
    });

    it("lists the texts found inside records under the named ones, four before All results", async () => {
        results.value = [hit("task/1", "#1 Socket")];
        texts.value = [1, 2, 3, 4, 5].map((number) => found(number));
        await open("socket");

        expect(shown()).toHaveLength(6);
        expect(shown()[0]).toBe("#1 SocketTask");
        expect(shown()[1]).toContain("Sentence 1");
        expect(shown().at(-1)).toBe("All results");

        await press("ArrowUp");
        await press("Enter");

        expect(shown()).toHaveLength(6);
        expect(shown().at(-1)).toContain("Sentence 5");
    });

    it("opens a found text at its message with Enter", async () => {
        texts.value = [found(1)];
        await open("socket");

        await press("Enter");

        expect(useShellOverlays().isSearchOpen.value).toBe(false);
        expect(visit).toHaveBeenCalledWith("/chats/talk?message=1");
    });

    it("opens the filter row with Control and K, moves along it with the arrows and goes back with Escape", async () => {
        await open("socket");

        const opened = await press("k", { ctrlKey: true });

        expect(opened.defaultPrevented).toBe(true);
        expect(focused()).toBe("In");

        await pressOn("ArrowRight");
        expect(focused()).toBe("Exact phrase");

        await pressOn("ArrowLeft");
        await pressOn("ArrowLeft");
        expect(focused()).toBe("Date");

        const escape = await pressOn("Escape");

        expect(escape.defaultPrevented).toBe(true);
        expect(document.activeElement?.hasAttribute("data-search-input")).toBe(true);
        expect(useShellOverlays().isSearchOpen.value).toBe(true);
    });

    it.each([
        ["the filter button", () => document.body.querySelector<HTMLElement>("[data-filter-toggle]")?.click()],
        ["a second Control and K", () => void press("k", { ctrlKey: true })],
    ])("stays open and shows the four filters with %s", async (_, ask) => {
        await open("socket");

        ask();
        await nextTick();
        await nextTick();

        expect(filterButtons()).toEqual(["In", "Exact phrase", "From", "Date"]);
        expect(focused()).toBe("In");
        expect(document.body.querySelector("[data-search-input]")).not.toBeNull();
        expect(useShellOverlays().isSearchOpen.value).toBe(true);
    });

    it("shows no made-up initials on the From button for Any person", async () => {
        const name = translate("core.frontend.spotlight.any_person");
        filters.value = { chat: null, match: "phrase", writer: { value: "person", name, mark: null }, date: null };
        await open("socket");

        expect(document.body.querySelector('[data-filter="From"]')?.textContent?.trim()).toBe(name);
    });

    it("takes away a chosen filter with Backspace, on its button or in the empty field", async () => {
        filters.value = { chat: { value: "inbox:1", label: "Invoices" }, match: "all", writer: null, date: null };
        await open("socket");

        document.body.querySelector<HTMLElement>('[data-filter="All words"]')?.focus();
        document.body.querySelector<HTMLElement>('[data-filter="Exact phrase"]')?.focus();
        await pressOn("Backspace");

        expect(filters.value.match).toBe("phrase");
        expect(filters.value.chat).not.toBeNull();

        await type("");
        await press("Backspace");

        expect(filters.value.chat).toBeNull();
    });

    it("leaves pages out once a filter is on, and offers the looser filters when nothing is found", async () => {
        lines.value = [line("New task", { takesWords: true }), line("Socket", { type: "page" })];
        filters.value = { chat: null, match: "phrase", writer: null, date: { type: "week" } };
        offers.value = [{ type: "without-date", count: 4, isCountCapped: false }];
        await open("socket");

        expect(document.body.textContent).toContain(translate("core.frontend.spotlight.nothing_found"));
        expect(shown()).toEqual(["Remove “Last 7 days”4 results"]);

        await press("Enter");

        expect(filters.value.date).toBeNull();
    });

    it("says how many results there are once the filter row shows", async () => {
        texts.value = [found(1), found(2)];
        await open("socket");

        expect(document.body.querySelector("[data-search-status]")).toBeNull();

        await press("k", { ctrlKey: true });

        expect(document.body.querySelector("[data-search-status]")?.textContent).toBe("2 results");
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
