import { computed, onMounted, reactive, watch, type ComputedRef, type Ref } from "vue";
import type { PanelItemData } from "@/generated/types/core";
import { PHONE_WIDTH } from "@/composables/useSidebar";
import { keepStored, readStored } from "@shared/browserStorage";
import { translate } from "@shared/translate";
import type { ViewOption } from "@shared/useViewOption";
import { useStoredChoice } from "@shared/useStoredChoice";

/** How large the lists beside a page are drawn, the same for every list. */
export type PanelListSize = "compact" | "normal" | "large";

/** What a line of a list shows besides its icon, its title and what stands at its end. */
export type PanelListPart = "line" | "priority" | "complexity";

const SIZES: readonly PanelListSize[] = ["compact", "normal", "large"];
const PARTS: readonly PanelListPart[] = ["line", "priority", "complexity"];
const ON = "on";
const OFF = "off";

/**
 * How the user wants the list to look: its size, and the parts its lines show, which every list keeps for each size
 * apart. A part is offered from the moment an item of the list has it. A compact list of items with a mark starts with
 * what happens now, which stands on their one line.
 */
export function usePanelListView(
    panel: string,
    items: () => PanelItemData[],
): { size: Ref<PanelListSize>; parts: ComputedRef<PanelListPart[]>; options: ComputedRef<ViewOption[]> } {
    const size = useStoredChoice<PanelListSize>("panel-list-size", ["normal", "compact", "large"]);
    const chosenParts = reactive(new Map<PanelListSize, PanelListPart[]>());
    const offered = reactive(new Set<PanelListPart>());

    const hasMarks = computed(() => items().some(({ mark }) => mark !== null));
    const parts = computed(() => chosenParts.get(size.value) ?? startingParts(size.value, hasMarks.value));

    const options = computed<ViewOption[]>(() => [
        {
            control: "segments",
            label: translate("core.frontend.shared.use_panel_list_view.size"),
            choices: SIZES.map((value) => ({ value, label: sizeLabel(value) })),
            chosen: size.value,
            choose: chooseSize,
        },
        ...PARTS.filter((part) => offered.has(part)).map((part) => partOption(part)),
    ]);

    onMounted(readParts);
    watch(items, offerParts, { immediate: true });

    function readParts(): void {
        for (const listSize of SIZES) {
            const stored = readStored("local", storageKeyOf(listSize));

            if (stored === null) continue;

            const names = stored.split(",");

            chosenParts.set(
                listSize,
                PARTS.filter((part) => names.includes(part)),
            );
        }
    }

    function offerParts(listed: PanelItemData[]): void {
        for (const item of listed) {
            if (item.line !== null) offered.add("line");
            for (const { mark } of item.settings) {
                if (mark !== null) offered.add(mark);
            }
        }
    }

    function partOption(part: PanelListPart): ViewOption {
        return {
            control: "switch",
            heading: translate("core.frontend.shared.use_panel_list_view.show"),
            label: partLabel(part),
            choices: [
                { value: ON, label: ON },
                { value: OFF, label: OFF },
            ],
            chosen: parts.value.includes(part) ? ON : OFF,
            choose: (value) => showPart(part, value === ON),
        };
    }

    function chooseSize(value: string): void {
        const chosen = SIZES.find((candidate) => candidate === value);

        if (chosen !== undefined) size.value = chosen;
    }

    function showPart(part: PanelListPart, isShown: boolean): void {
        const shown = PARTS.filter((candidate) => (candidate === part ? isShown : parts.value.includes(candidate)));

        chosenParts.set(size.value, shown);
        keepStored("local", storageKeyOf(size.value), shown.join(","));
    }

    function storageKeyOf(listSize: PanelListSize): string {
        return `panel-list-shows:${panel}:${listSize}`;
    }

    return { size, parts, options };
}

/** A compact line starts as an icon, a name and a number; on a phone the complexity would cost the title a line. */
function startingParts(size: PanelListSize, hasMarks: boolean): PanelListPart[] {
    if (size === "compact") return hasMarks ? ["line"] : [];

    return window.matchMedia(PHONE_WIDTH).matches ? ["line", "priority"] : [...PARTS];
}

function sizeLabel(size: PanelListSize): string {
    return {
        compact: translate("core.frontend.shared.use_panel_list_view.compact"),
        normal: translate("core.frontend.shared.use_panel_list_view.normal"),
        large: translate("core.frontend.shared.use_panel_list_view.large"),
    }[size];
}

function partLabel(part: PanelListPart): string {
    return {
        line: translate("core.frontend.shared.use_panel_list_view.line"),
        priority: translate("core.frontend.shared.use_panel_list_view.priority"),
        complexity: translate("core.frontend.shared.use_panel_list_view.complexity"),
    }[part];
}
