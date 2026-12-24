<script setup lang="ts">
import { useAutoAnimate } from "@formkit/auto-animate/vue";
import { isBeingDeleted } from "@shared/askedActions";
import { LIST_MOTION } from "@shared/listMotion";
import { itemsBySection } from "@shared/listSections";
import { useGroupFolds } from "@shared/useGroupFolds";
import { useSectionMotion } from "@shared/useSectionMotion";
import { computed, type Component } from "vue";
import { CORNER_MARKS } from "@components/icon/cornerMarks";
import ListGroup from "@components/list/ListGroup.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ListFrameData, ListPageItemData, ListResultsData, ListSectionData } from "@/generated/types/core";

/**
 * The items of a list page, with its note above them, each drawn by the layout's row, the
 * page's own or the default one, under the headings of the sections the page names. A section that folds stays folded or
 * open as a user left it, and is open while it is the only one on the page. The chosen item leads back to the list, so
 * clicking it again closes it.
 */

// ----------[ Types ]----------

type HeadingLine = {
    key: string;
    heading: ListSectionData;
    hasBand: boolean;
    isFirst: boolean;
    isUnderHeading: boolean;
    isFolding: boolean;
    isOpen: boolean;
    waitingCount: number;
};
type ItemLine = { key: string; item: ListPageItemData; isUnderBand: boolean };
type Line = HeadingLine | ItemLine;

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    selectedKey: string | null;
    listHref: string;
    rowComponent?: Component;
}>();

const HEADING = { role: "heading", "aria-level": 2 };

// ----------[ Composables ]----------

const [list, setMotion] = useAutoAnimate<HTMLElement>(LIST_MOTION);
const { isOpen, setOpen } = useGroupFolds(`list-section.${props.listHref.split("?")[0]}`, () => props.results.sections);

// ----------[ Computed ]----------

const remaining = computed(() => props.results.items.filter((item) => !isBeingDeleted(item.key)));

const sections = computed(() => itemsBySection(remaining.value, props.results.sections));

const lines = computed(() => {
    const shown: Line[] = [];

    for (const { key, heading, items } of sections.value) {
        const hasBand = heading?.isFolding ?? false;
        const isFolding = hasBand && sections.value.length > 1;
        const isShown = heading === null || !isFolding || isOpen(heading);

        if (heading !== null) {
            const last = shown.at(-1);

            shown.push({
                key: `section-${key}`,
                heading,
                hasBand,
                isFirst: last === undefined,
                isUnderHeading: last !== undefined && "heading" in last,
                isFolding,
                isOpen: isShown,
                waitingCount: items.every(waitsForSomebody) ? heading.total : 0,
            });
        }

        if (!isShown) continue;

        shown.push(...items.map((item, index) => ({ key: item.key, item, isUnderBand: hasBand && index === 0 })));
    }

    return shown;
});

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    if (props.rowComponent) return props.rowComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});

// ----------[ Lifecycle ]----------

useSectionMotion(list, () => props.results, setMotion);

// ----------[ Methods ]----------

// The items of a section by status share that status, so all of them wait or none does, on the other pages too.
function waitsForSomebody(item: ListPageItemData): boolean {
    return item.iconStatus !== null && CORNER_MARKS[item.iconStatus] === "waiting";
}

function shownItemOf(item: ListPageItemData): ListPageItemData {
    if (item.key !== props.selectedKey || item.href === null) return item;

    return { ...item, href: props.listHref };
}
</script>

<template>
    <template v-if="frame.note">
        <p class="px-4 py-2 text-small text-text-3" data-list-page-note>{{ frame.note }}</p>
    </template>
    <ul
        ref="list"
        role="list"
        class="flex flex-col gap-0.5"
        :class="{ '[overflow-anchor:none]': results.sections.length > 0 }"
        data-list-page-items
    >
        <template v-for="line in lines" :key="line.key">
            <template v-if="'heading' in line">
                <li
                    class="sticky top-0 z-2"
                    :class="{ 'mt-[7px]': !line.isFirst && !line.isUnderHeading, '-mt-0.5': line.isUnderHeading }"
                >
                    <div v-bind="line.isFolding ? HEADING : {}">
                        <ListGroup
                            :variant="line.hasBand ? 'section' : 'page'"
                            :label="line.heading.label"
                            :count="line.heading.total"
                            :has-line="!line.hasBand && !line.isFirst"
                            :is-folding="line.isFolding"
                            :open="line.isOpen"
                            :waiting-count="line.waitingCount"
                            @update:open="setOpen(line.heading.key, $event)"
                        />
                    </div>
                </li>
            </template>
            <template v-else>
                <li
                    class="mx-2 first:mt-2 last:mb-2"
                    :class="{ 'mt-1.5': line.isUnderBand }"
                    :data-section="line.item.section ?? undefined"
                >
                    <component
                        :is="itemComponent"
                        :item="shownItemOf(line.item)"
                        :selected="line.key === selectedKey"
                    />
                </li>
            </template>
        </template>
    </ul>
</template>
