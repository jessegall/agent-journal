import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch, type Ref } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import { MenuBinding } from "@shared/menuActions";
import { firstOfEachType, spotlightMatches } from "@shared/spotlightMatches";
import { translate } from "@shared/translate";
import { useMenuHost } from "@shared/useContextMenu";
import { useFetchedMenu } from "@shared/useFetchedMenu";
import { useHostedPageActions } from "@shared/usePageActions";
import type {
    CreationFormData,
    MenuItemData,
    SearchFoundData,
    SearchOfferData,
    SearchResultData,
    SpotlightItemData,
    SpotlightSearchData,
} from "@/generated/types/core";

/** One line the Spotlight draws, and what choosing it does; one with a found text is drawn with who wrote it. */
export type SpotlightRow = {
    name: string;
    isNaming?: boolean;
    place: string | null;
    icon: IconName | null;
    isDangerous: boolean;
    mark?: string;
    found?: SearchFoundData;
    choose: () => void;
};

/** What was chosen first, whose own choices show next: those it holds, or the menu its mark names. */
type SpotlightStep = { name: string; items: MenuItemData[]; mark: string | null };

/** What an item of a line is run with: the form it opens, and the words that found nothing. */
type Chosen = { form: CreationFormData | null; words: string };

/** What the filters are: whether any is chosen, what the chosen period is called, and how an offer changes them. */
type Filtering = {
    isNarrowed: Ref<boolean>;
    periodName: Ref<string>;
    apply: (offer: SearchOfferData["type"]) => void;
};

const SPOTLIGHT = new MenuBinding({ key: "spotlight", subject: "" });

const NOTHING_TAKEN: Chosen = { form: null, words: "" };

/** How many found texts show before All results. */
const FOUND_SHOWN = 4;

/**
 * The lines the Spotlight shows: pages, settings, actions and found records, or the choices of the opened line; with a
 * filter on records and texts only those, looser filters when nothing is found, and else lines that make something new.
 * A line that does something closes the window first.
 */
export function useSpotlightRows(
    words: Ref<string>,
    search: Ref<SpotlightSearchData>,
    isSearching: Ref<boolean>,
    filtering: Filtering,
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
    const isExpanded = computed(() => isEveryShown.value || filtering.isNarrowed.value);

    const choices = computed(() => {
        if (step.value === null) return [];
        if (step.value.mark === null) return step.value.items;

        return menu.value?.groups.flatMap((group) => group.items) ?? [];
    });

    const found = computed<SpotlightRow[]>(() => {
        const isNarrowed = filtering.isNarrowed.value;
        const { lines: records, found: texts } = search.value;
        const matched = isNarrowed ? [] : spotlightMatches(lines.value, typed.value);
        const shown = isEveryShown.value ? matched : firstOfEachType(matched, (line) => line.type);
        const named = isExpanded.value ? records : firstOfEachType(records, (result) => result.sort ?? "");
        const shownTexts = isExpanded.value ? texts : texts.slice(0, FOUND_SHOWN);
        const hidden = matched.length - shown.length + records.length - named.length + texts.length - shownTexts.length;

        const listed = [...shown.map(lineRow), ...named.map(recordRow), ...shownTexts.map(textRow)];

        if (!isExpanded.value && hidden > 0) listed.push(everyRow());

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

        const changes = search.value.offers.map(changeRow);

        if (filtering.isNarrowed.value) return changes;

        return [...changes, ...lines.value.filter((line) => line.takesWords).map(offerRow)];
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

    function changeRow(offer: SearchOfferData): SpotlightRow {
        const names = {
            "all-words": translate("core.frontend.spotlight.search_all_words"),
            "any-word": translate("core.frontend.spotlight.search_any_word"),
            "without-date": translate("core.frontend.spotlight.remove", { name: filtering.periodName.value }),
            cleared: translate("core.frontend.spotlight.clear_filters"),
        };
        const isLooser = offer.type === "all-words" || offer.type === "any-word";

        return {
            name: names[offer.type],
            place: resultsText(offer.count, offer.isCountCapped),
            icon: isLooser ? "search" : "close",
            isDangerous: false,
            choose: () => filtering.apply(offer.type),
        };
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
            choose: () => visit(result.address),
        };
    }

    function textRow(text: SearchFoundData): SpotlightRow {
        return {
            name: text.sentence,
            place: text.place,
            icon: null,
            isDangerous: false,
            mark: text.contextMenu?.mark,
            found: text,
            choose: () => visit(text.address),
        };
    }

    function visit(address: string): void {
        close();
        router.visit(address);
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

    return { rows, step, isExpanded, isReadingMenu, isNothingFound, read, openMenuOf, goBack };
}

/** How many results there are, as one line says it. */
export function resultsText(count: number, isCapped: boolean): string {
    if (isCapped) return translate("core.frontend.spotlight.results_more", { count });

    return translate("core.frontend.spotlight.results", { count });
}
