// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { computed, nextTick, ref } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { SearchResultData } from "@/generated/types/all";

const results = ref<SearchResultData[]>([]);
const words = ref("");
const isLoading = ref(false);
const isTooShort = computed(() => words.value.trim().length < 2);
const visit = vi.fn();
const reset = vi.fn();

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { visit, reload: (...given: unknown[]) => reload(...given) },
}));
vi.mock("@/composables/useSearchResults", () => ({
    useSearchResults: () => ({ words, results, isLoading, isTooShort, reset }),
}));

const { default: SearchPalette } = await import("./SearchPalette.vue");
const { useShellOverlays } = await import("@/composables/useShellOverlays");
const { menuHosted } = await import("@shared/testing/pageActionHost");

function hit(key: string, title: string, line: string | null = null): SearchResultData {
    const address = `/${key.replace(":", "/")}`;

    return { key, title, line, address, contextMenu: { mark: `record/${key}` }, icon: "todos", sort: null };
}

let mounted: VueWrapper | null = null;

function open(): void {
    useShellOverlays().isSearchOpen.value = true;
    mounted = mount(menuHosted(SearchPalette), { attachTo: document.body, props: { shell } });
}

function press(key: string): void {
    document.body
        .querySelector("[data-search-input]")
        ?.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true }));
}

function activeTitles(): string[] {
    return Array.from(document.body.querySelectorAll('[role="option"][aria-selected="true"]')).map(
        (option) => option.textContent?.trim() ?? "",
    );
}

describe("SearchPalette", () => {
    afterEach(() => {
        mounted?.unmount();
        mounted = null;
        useShellOverlays().isSearchOpen.value = false;
        words.value = "";
        results.value = [];
        visit.mockReset();
        document.body.innerHTML = "";
    });

    it("is only its search box while the words are short, and says so when nothing matches", async () => {
        open();
        await nextTick();
        expect(document.body.querySelector("[data-search-palette]")?.textContent?.trim()).toBe("");
        expect(document.body.querySelector('[role="listbox"]')).toBeNull();

        words.value = "zzz";
        await nextTick();
        expect(document.body.textContent).toContain(shell.noResultsLabel);
    });

    it("lists each hit with its line and opens the chosen one's address with Enter", async () => {
        words.value = "sock";
        results.value = [hit("note:1", "#1 Fix the socket", "open"), hit("rule:2", "Close every socket")];
        open();
        await nextTick();

        expect(document.body.querySelectorAll('[role="option"]')).toHaveLength(2);
        expect(document.body.textContent).toContain("open");

        press("ArrowDown");
        await nextTick();
        press("Enter");

        expect(visit).toHaveBeenCalledWith("/rule/2");
        expect(useShellOverlays().isSearchOpen.value).toBe(false);
    });

    it("opens a hit that is clicked and forgets the words when it closes", async () => {
        words.value = "sock";
        results.value = [hit("note:1", "#1 Fix the socket")];
        open();
        await nextTick();

        (document.body.querySelector('[role="option"]') as HTMLElement).click();
        await nextTick();

        expect(visit).toHaveBeenCalledWith("/note/1");
        expect(reset).toHaveBeenCalled();
    });

    it("moves the active result with the arrow keys of the search box", async () => {
        words.value = "sock";
        results.value = [hit("note:1", "One"), hit("rule:2", "Two"), hit("script:3", "Three")];
        open();
        await nextTick();

        expect(activeTitles()).toEqual(["One"]);

        press("ArrowDown");
        await nextTick();
        expect(activeTitles()).toEqual(["Two"]);

        press("ArrowUp");
        await nextTick();
        press("ArrowUp");
        await nextTick();
        expect(activeTitles()).toEqual(["Three"]);
    });

    it("has no active result and opens nothing on Enter when nothing matches", async () => {
        words.value = "zzz";
        open();
        await nextTick();

        press("Enter");
        press("ArrowDown");
        await nextTick();

        expect(document.body.querySelectorAll('[aria-selected="true"]')).toHaveLength(0);
        expect(visit).not.toHaveBeenCalled();
    });

    it("starts a new search at its first result", async () => {
        words.value = "sock";
        results.value = [hit("note:1", "One"), hit("rule:2", "Two")];
        open();
        await nextTick();
        press("ArrowDown");
        await nextTick();
        expect(activeTitles()).toEqual(["Two"]);

        results.value = [hit("script:3", "Three"), hit("script:4", "Four")];
        await nextTick();
        await nextTick();

        expect(activeTitles()).toEqual(["Three"]);
    });

    it("gives each hit dots named after it, and reads its record's menu once when they are pressed", async () => {
        open();
        words.value = "sock";
        results.value = [hit("note:1", "#1 Fix the socket")];
        await nextTick();

        const dots = document.body.querySelector<HTMLElement>("[data-search-palette] [data-item-menu]");
        dots?.click();
        await nextTick();

        expect(dots?.getAttribute("aria-label")).toBe("More actions for #1 Fix the socket");
        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload.mock.calls[0]?.[0]).toMatchObject({ data: { menuTarget: "record/note%3A1" } });
    });

    it("shows each record with the icon and the word of what it is, before its line", async () => {
        open();
        words.value = "socket";
        results.value = [
            { ...hit("task:1", "#1 Socket", "Open"), sort: "Task" },
            { ...hit("note:2", "#2"), sort: "Note" },
        ];
        await nextTick();

        const rows = Array.from(document.body.querySelectorAll('[role="option"]'));

        expect(rows.map((row) => row.textContent?.replace(/\s+/g, " ").trim())).toEqual([
            "#1 SocketTask · Open",
            "#2Note",
        ]);
        expect(rows.every((row) => row.querySelector("[data-search-icon]") !== null)).toBe(true);
    });
});
