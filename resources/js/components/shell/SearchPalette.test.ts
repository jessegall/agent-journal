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

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));
vi.mock("@/composables/useSearchResults", () => ({
    useSearchResults: () => ({ words, results, isLoading, isTooShort, reset }),
}));

const { default: SearchPalette } = await import("./SearchPalette.vue");
const { useShellOverlays } = await import("@/composables/useShellOverlays");

function hit(key: string, title: string, line: string | null = null): SearchResultData {
    return { key, title, line, address: `/${key.replace(":", "/")}` };
}

let mounted: VueWrapper | null = null;

function open(): void {
    useShellOverlays().isSearchOpen.value = true;
    mounted = mount(SearchPalette, { attachTo: document.body, props: { shell } });
}

function press(key: string): void {
    document.body.querySelector("[data-search-input]")?.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true }));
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

    it("tells how to start while the words are short, and says so when nothing matches", async () => {
        open();
        await nextTick();
        expect(document.body.textContent).toContain(shell.searchHint);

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
});
