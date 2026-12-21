<script setup lang="ts">
import { useAutoAnimate } from "@formkit/auto-animate/vue";
import { isBeingDeleted } from "@shared/askedActions";
import { LIST_MOTION } from "@shared/listMotion";
import { itemsBySection } from "@shared/listSections";
import { useSectionMotion } from "@shared/useSectionMotion";
import { computed, type Component } from "vue";
import ListGroup from "@components/list/ListGroup.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ListFrameData, ListPageItemData, ListResultsData, ListSectionData } from "@/generated/types/core";

/**
 * The items of a list page, with its note above them, each drawn by the layout's row, the
 * page's own or the default one, under the headings of the sections the page names. The chosen item leads back to the
 * list, so clicking it again closes it.
 */

// ----------[ Types ]----------

type Line = { key: string; heading: ListSectionData; hasLine: boolean } | { key: string; item: ListPageItemData };

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ListFrameData;
    results: ListResultsData;
    selectedKey: string | null;
    listHref: string;
    rowComponent?: Component;
}>();

// ----------[ Composables ]----------

const [list, setMotion] = useAutoAnimate<HTMLElement>(LIST_MOTION);

// ----------[ Computed ]----------

const remaining = computed(() => props.results.items.filter((item) => !isBeingDeleted(item.key)));

const lines = computed(() =>
    itemsBySection(remaining.value, props.results.sections).flatMap(({ key, heading, items }, index): Line[] => {
        const itemLines = items.map((item) => ({ key: item.key, item }));

        return heading ? [{ key: `section-${key}`, heading, hasLine: index > 0 }, ...itemLines] : itemLines;
    }),
);

const itemComponent = computed(() => {
    const named = props.frame.itemComponent;

    if (props.rowComponent) return props.rowComponent;

    return named === undefined ? ListPageItem : pageComponent(named);
});

// ----------[ Lifecycle ]----------

useSectionMotion(list, () => props.results, setMotion);

// ----------[ Methods ]----------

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
                <li class="sticky top-0 z-2 not-first:mt-[7px]">
                    <ListGroup
                        variant="page"
                        :label="line.heading.label"
                        :count="line.heading.total"
                        :has-line="line.hasLine"
                    />
                </li>
            </template>
            <template v-else>
                <li class="mx-2 first:mt-2 last:mb-2" :data-section="line.item.section ?? undefined">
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
