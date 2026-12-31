<script setup lang="ts">
import { useAutoAnimate } from "@formkit/auto-animate/vue";
import { isRemoved } from "@shared/askedActions";
import { LIST_MOTION } from "@shared/listMotion";
import { itemsBySection } from "@shared/listSections";
import { translate } from "@shared/translate";
import { useGroupFolds } from "@shared/useGroupFolds";
import { useListPages } from "@shared/useListPages";
import { useSectionMotion } from "@shared/useSectionMotion";
import { pathOf } from "@shared/pathOf";
import { computed, watch, type Component } from "vue";
import { CORNER_MARKS } from "@components/icon/cornerMarks";
import ListGroupLine from "@components/list/ListGroupLine.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ListSectionLine from "@components/list/ListSectionLine.vue";
import ShowMoreLine from "@components/list/ShowMoreLine.vue";
import { pageComponent } from "@layouts/pageComponents";
import type {
    ListFrameData,
    ListGroupData,
    ListPageItemData,
    ListResultsData,
    ListSectionData,
} from "@/generated/types/core";

/**
 * The items of a list page, under the headings of its sections and the heads of the chats they come from. A section or a
 * chat stays folded or open as a user left it, one that does not show all of its records ends in a line that shows more,
 * and those of a folded chat come once it opens.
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

type GroupLine = {
    key: string;
    group: ListGroupData;
    isInSection: boolean;
    isFirst: boolean;
    isUnderHead: boolean;
    isOpen: boolean;
    waitingCount: number;
};

type ItemLine = { key: string; item: ListPageItemData; isUnderBand: boolean };
type MoreLine = { key: string; moreOf: string; label: string };
type Line = HeadingLine | GroupLine | ItemLine | MoreLine;

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    selectedKey: string | null;
    listHref: string;
    rowComponent?: Component;
}>();

const RESULTS = "results";
const WHOLE_LIST = "whole-list";
const LIST_PATH = pathOf(props.listHref);

// ----------[ Composables ]----------

const [list, setMotion] = useAutoAnimate<HTMLElement>(LIST_MOTION);
const { isOpen, setOpen } = useGroupFolds(`list-section.${LIST_PATH}`, () => props.results.sections);
const groupFolds = useGroupFolds(`list-group.${LIST_PATH}`, () => props.results.groups);
const { showMore } = useListPages(RESULTS);

// ----------[ Computed ]----------

const remaining = computed(() => props.results.items.filter((item) => !isRemoved(item.key)));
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

        const groups = groupsIn(heading);

        if (groups.length === 0) {
            shown.push(...itemLinesOf(items, hasBand));
            continue;
        }

        for (const group of groups) shown.push(...groupLinesOf(group, items, shown.at(-1)));

        shown.push(...moreChatsOf(heading));
    }

    return shown;
});

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    if (props.rowComponent) return props.rowComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});

const openWithoutRecords = computed(() =>
    props.results.groups
        .filter((group) => group.total > 0 && group.hiddenCount === group.total && groupFolds.isOpen(group))
        .map(({ key }) => key),
);

// ----------[ Watchers ]----------

watch(
    () => openWithoutRecords.value.join(" "),
    () => {
        if (openWithoutRecords.value.length > 0) showMore(...openWithoutRecords.value);
    },
);

// ----------[ Lifecycle ]----------

useSectionMotion(list, () => props.results, setMotion);

// ----------[ Methods ]----------

function groupsIn(heading: ListSectionData | null): ListGroupData[] {
    return props.results.groups.filter(({ section }) => section === (heading?.key ?? null));
}

function itemLinesOf(items: ListPageItemData[], hasBand: boolean): ItemLine[] {
    return items.map((item, index) => ({ key: item.key, item, isUnderBand: hasBand && index === 0 }));
}

function groupLinesOf(group: ListGroupData, items: ListPageItemData[], above: Line | undefined): Line[] {
    const ofGroup = items.filter((item) => item.ownerGroup === group.key);
    const more = moreLineOf(group);

    if (!group.hasHead) return [...itemLinesOf(ofGroup, true), ...more];

    const isInSection = group.section !== null;
    const isGroupOpen = groupFolds.isOpen(group);

    const head: GroupLine = {
        key: `group-${group.key}`,
        group,
        isInSection,
        isFirst: above === undefined,
        isUnderHead: above !== undefined && ("heading" in above || "group" in above),
        isOpen: isGroupOpen,
        waitingCount: ofGroup.length > 0 && ofGroup.every(waitsForSomebody) ? group.total : 0,
    };

    if (!isGroupOpen) return [head];

    return [head, ...itemLinesOf(ofGroup, !isInSection), ...more];
}

function moreLineOf(group: ListGroupData): MoreLine[] {
    if (group.hiddenCount === 0) return [];

    const label = translate("core.frontend.list.owner_group.more", { count: group.hiddenCount });

    return [{ key: `more-${group.key}`, moreOf: group.key, label }];
}

function moreChatsOf(heading: ListSectionData | null): MoreLine[] {
    const { key, hiddenGroupCount: count } = heading ?? {
        key: WHOLE_LIST,
        hiddenGroupCount: props.results.hiddenGroupCount,
    };

    if (count === 0) return [];

    const label = translate("core.frontend.list.owner_group.more_chats", { count });

    return [{ key: `more-chats-${key}`, moreOf: key, label }];
}

function sectionOf(item: ListPageItemData): string | undefined {
    return item.ownerGroup ?? item.section ?? undefined;
}

function foldAll(isEveryOpen: boolean): void {
    for (const { key } of props.results.groups) groupFolds.setOpen(key, isEveryOpen);
}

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
    <template v-if="results.found && results.total > 0">
        <p class="px-4 py-2 text-small text-text-3" role="status" data-list-page-found>{{ results.found }}</p>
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
                <ListSectionLine
                    :heading="line.heading"
                    :has-band="line.hasBand"
                    :is-first="line.isFirst"
                    :is-under-heading="line.isUnderHeading"
                    :is-folding="line.isFolding"
                    :is-open="line.isOpen"
                    :waiting-count="line.waitingCount"
                    @update:open="setOpen(line.heading.key, $event)"
                />
            </template>
            <template v-else-if="'group' in line">
                <ListGroupLine
                    :group="line.group"
                    :is-in-section="line.isInSection"
                    :is-first="line.isFirst"
                    :is-under-head="line.isUnderHead"
                    :is-open="line.isOpen"
                    :waiting-count="line.waitingCount"
                    @update:open="groupFolds.setOpen(line.group.key, $event)"
                    @fold-all="foldAll"
                />
            </template>
            <template v-else-if="'moreOf' in line">
                <li class="mx-2 last:mb-2">
                    <ShowMoreLine :label="line.label" @click="showMore(line.moreOf)" />
                </li>
            </template>
            <template v-else>
                <li
                    class="mx-2 first:mt-2 last:mb-2"
                    :class="{ 'mt-1.5': line.isUnderBand }"
                    :data-section="sectionOf(line.item)"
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
