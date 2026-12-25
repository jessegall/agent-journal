import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

const isHelpOpen = ref(false);
const isSearchOpen = ref(false);

/** The searches of the pages that take the search key, the last one counts. */
const pageSearches = shallowRef<PageSearch[]>([]);
const pageSearch = computed(() => pageSearches.value.findLast(({ isOn }) => isOn()));

type PageSearch = { open: () => void; isOn: () => boolean };

const FIELD = 'input, textarea, select, [contenteditable=""], [contenteditable="true"]';

/**
 * Whether the search palette and the keyboard help are open. They
 * are the shell's, so the topbar buttons, the shortcuts and the dialogs share this state; one of them is open at a time.
 */
export function useShellOverlays() {
    return { isHelpOpen, isSearchOpen };
}

/**
 * Has the search key open the page's own search in place of the palette, while the page is there and has one.
 */
export function usePageSearch(open: () => void, isOn: () => boolean): void {
    const search: PageSearch = { open, isOn };

    onMounted(() => (pageSearches.value = [...pageSearches.value, search]));
    onBeforeUnmount(() => (pageSearches.value = pageSearches.value.filter((other) => other !== search)));
}

/**
 * The shortcuts that open them, for the shell to keep while it is mounted: Control or Command with K opens the search
 * palette and a ? outside a field opens the help. A shortcut never opens a second dialog over an open one.
 * Each is declared for the help as it is handled.
 */
export function useShellShortcuts(): void {
    const anywhere = translate("core.frontend.use_shell_overlays.anywhere");

    useShortcuts(
        anywhere,
        [{ keys: ["Ctrl", "K"], does: translate("core.frontend.use_shell_overlays.every_command_page_and") }],
        () => pageSearch.value === undefined,
    );
    useShortcuts(anywhere, [{ keys: ["?"], does: translate("core.frontend.use_shell_overlays.open_this_help") }]);

    function openSearch(): void {
        if (pageSearch.value === undefined) isSearchOpen.value = true;
        else pageSearch.value.open();
    }

    function press(event: KeyboardEvent): void {
        if (hasCommandKey(event) && event.key.toLowerCase() === "k") {
            event.preventDefault();

            if (!isHelpOpen.value) openSearch();

            return;
        }

        const requestsForHelp = event.key === "?" && !hasCommandKey(event);
        const isTypingInField = event.target instanceof Element && event.target.closest(FIELD) !== null;

        if (requestsForHelp && !isTypingInField) {
            event.preventDefault();
            isHelpOpen.value = true;
        }
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
