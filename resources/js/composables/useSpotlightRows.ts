import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch, type Ref } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import { MenuBinding } from "@shared/menuActions";
import { firstOfEachType, spotlightMatches } from "@shared/spotlightMatches";
import { translate } from "@shared/translate";
import { useMenuHost } from "@shared/useContextMenu";
import { useFetchedMenu } from "@shared/useFetchedMenu";
import { useHostedPageActions } from "@shared/usePageActions";
import type { CreationFormData, MenuItemData, SearchResultData, SpotlightItemData } from "@/generated/types/core";

/** One line the Spotlight draws, and what choosing it does. */
export type SpotlightRow = {
    name: string;
    isNaming?: boolean;
    place: string | null;
    icon: IconName | null;
    isDangerous: boolean;
    mark?: string;
    choose: () => void;
};

/** What was chosen first, whose own choices show next: those it holds, or the menu its mark names. */
type SpotlightStep = { name: string; items: MenuItemData[]; mark: string | null };

/** What an item of a line is run with: the form it opens, and the words that found nothing. */
type Chosen = { form: CreationFormData | null; words: string };

const SPOTLIGHT = new MenuBinding({ key: "spotlight", subject: "" });

const NOTHING_TAKEN: Chosen = { form: null, words: "" };

/**
 * The lines the Spotlight shows for the typed words: pages, settings and actions, then the records found, or the choices of
 * the line that was opened. When nothing is found, the lines that make something new offer it with those words. A line
 * that does something closes the window first.
 */
export function useSpotlightRows(
    words: Ref<string>,
    results: Ref<SearchResultData[]>,
    isSearching: Ref<boolean>,
    close: () => void,
) {
    const page = usePage<{ spotlight?: SpotlightItemData[] }>();
    const host = useMenuHost();
    const pageActions = useHostedPageActions();
    const step = ref<SpotlightStep | null>(null);
    const isEveryShown = ref(false);
    const { menu, status, read: readMenu } = useFetchedMenu(() => step.value?.mark ?? "");

    const typed = computed(() => words.value.trim());
    const lines = computed(() => page.props.spotlight ?? []);

    const choices = computed(() => {
        if (step.value === null) return [];
        if (step.value.mark === null) return step.value.items;

        return menu.value?.groups.flatMap((group) => group.items) ?? [];
    });

    const found = computed<SpotlightRow[]>(() => {
        const matched = spotlightMatches(lines.value, typed.value);
        const shown = isEveryShown.value ? matched : firstOfEachType(matched, (line) => line.type);
        const records = isEveryShown.value
            ? results.value
            : firstOfEachType(results.value, (result) => result.sort ?? "");
        const hasMore = shown.length + records.length < matched.length + results.value.length;

        const listed = [...shown.map(lineRow), ...records.map(recordRow)];

        if (hasMore) listed.push(everyRow());

        return listed;
    });

    const isReadingMenu = computed(() => step.value?.mark != null && status.value === "loading");

    const isNothingFound = computed(() => {
        const isStillLooking = typed.value === "" || page.props.spotlight === undefined || isSearching.value;

        if (isStillLooking) return false;
        if (step.value !== null) return !isReadingMenu.value && rows.value.length === 0;

        return found.value.length === 0;
    });

    const rows = computed<SpotlightRow[]>(() => {
        if (step.value !== null) {
            const wanted = typed.value.toLowerCase();

            const matching = choices.value.filter((item) => item.label.toLowerCase().includes(wanted));

            return matching.map((item) => choiceRow(item));
        }

        const showsFound = found.value.length > 0 || typed.value === "" || isSearching.value;

        if (showsFound) return found.value;

        return lines.value.filter((line) => line.takesWords).map(offerRow);
    });

    watch(typed, () => (isEveryShown.value = false));

    /** Reads the lines there are before anybody types, once the window opens. */
    function read(): void {
        router.reload({ only: ["spotlight"], preserveUrl: true, preserveErrors: true, showProgress: false });
    }

    function choiceRow(item: MenuItemData, chosen: Chosen = NOTHING_TAKEN): SpotlightRow {
        return {
            name: item.label,
            place: item.disabledReason,
            icon: item.icon as IconName | null,
            isDangerous: item.dangerous,
            choose: () => chooseItem(item, chosen),
        };
    }

    function lineRow(line: SpotlightItemData): SpotlightRow {
        return { ...choiceRow(line.item, { form: line.form, words: "" }), place: line.place };
    }

    function offerRow(line: SpotlightItemData): SpotlightRow {
        const name = translate("core.frontend.spotlight.with_words", { name: line.item.label, words: typed.value });

        return { ...choiceRow(line.item, { form: line.form, words: typed.value }), name, place: line.place };
    }

    function everyRow(): SpotlightRow {
        return {
            name: translate("core.frontend.spotlight.more"),
            place: null,
            icon: null,
            isDangerous: false,
            choose: () => (isEveryShown.value = true),
        };
    }

    function recordRow(result: SearchResultData): SpotlightRow {
        return {
            name: result.title,
            isNaming: result.isNaming,
            place: result.sort,
            icon: result.icon as IconName | null,
            isDangerous: false,
            mark: result.contextMenu?.mark,
            choose: () => {
                close();
                router.visit(result.address);
            },
        };
    }

    function chooseItem(item: MenuItemData, chosen: Chosen): void {
        if (item.disabledReason !== null) return;

        if (item.items.length > 0) {
            openStep({ name: item.label, items: item.items, mark: null });

            return;
        }

        const binding = step.value?.mark == null ? SPOTLIGHT : host.bindingOf(step.value.mark);
        const forms = chosen.form === null ? [] : [chosen.form];

        close();
        host.run(item, document.body, pageActions, binding, { selectedText: chosen.words, forms });
    }

    /** Shows what can be done with the record of the row; nothing for a row without a menu. */
    function openMenuOf(row: SpotlightRow): void {
        if (row.mark === undefined) return;

        openStep({ name: row.name, items: [], mark: row.mark });
        readMenu();
    }

    function openStep(opened: SpotlightStep): void {
        step.value = opened;
        words.value = "";
    }

    function goBack(): void {
        step.value = null;
        words.value = "";
    }

    return { rows, step, isReadingMenu, isNothingFound, read, openMenuOf, goBack };
}
