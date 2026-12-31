<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoldChevron from "@components/list/FoldChevron.vue";
import { useCurrentNavigation } from "@/composables/useCurrentNavigation";
import { useMenuFolds } from "@/composables/useMenuFolds";
import type { NavigationRowData } from "@/generated/types/all";
import { useSidebarMini } from "./sidebarMini";
import SidebarRow from "./SidebarRow.vue";
import SidebarRowSign from "./SidebarRowSign.vue";

/**
 * A row of records in the sidebar, with the rows under it. The name opens its page. The rows under it show while the open
 * page is the row or below it, and the arrow beside it keeps them open or closes them. The collapsed sidebar shows no rows
 * under a row, and marks it while one of those is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    row: NavigationRowData;
    place: string;
    depth: number;
}>();

// ----------[ Composables ]----------

const { currentUrl, holds } = useCurrentNavigation();
const folds = useMenuFolds();
const isMini = useSidebarMini();

// ----------[ Computed ]----------

const foldKey = computed(() => `row:${props.place}:${props.row.url}`);
const isInside = computed(() => holds(props.row));
const isShown = computed(() => folds.isShown(foldKey.value, isInside.value));
const isFolding = computed(() => props.row.rows.length > 0 && !isMini.value);
const holdsCurrent = computed(() => props.row.rows.some(holds));

const hoverText = computed(() => {
    if (!isMini.value) return props.row.hint ?? undefined;

    return props.row.hint === null ? props.row.label : `${props.row.label}, ${props.row.hint}`;
});

const contentId = computed(() => `sidebar-${foldKey.value}`);

// ----------[ Methods ]----------

function toggle(): void {
    folds.pressArrow(foldKey.value, isInside.value);
}
</script>

<template>
    <div class="relative flex flex-none flex-col">
        <SidebarRow
            :href="row.url"
            :icon="row.icon"
            :label="row.label"
            :hint="hoverText"
            :is-mini="isMini"
            :is-current="row.url === currentUrl"
            :is-held="isMini && holdsCurrent"
            :depth="depth"
            :class="{ 'pr-8 max-[760px]:pr-12': isFolding }"
            data-navigation-row
            @click="folds.enter(foldKey)"
        >
            <SidebarRowSign :row="row" :is-mini="isMini" />
        </SidebarRow>
        <template v-if="isFolding">
            <BaseButton
                class="absolute top-0 right-0 flex size-7 items-center justify-center rounded-button hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:size-11"
                :aria-label="row.label"
                :aria-expanded="isShown"
                :aria-controls="contentId"
                :data-fold-key="foldKey"
                data-navigation-fold
                @click="toggle"
            >
                <FoldChevron :is-open="isShown" />
            </BaseButton>
        </template>
    </div>
    <template v-if="isFolding">
        <div :id="contentId" class="flex flex-none flex-col gap-px max-[760px]:gap-0">
            <template v-if="isShown">
                <template v-for="child in row.rows" :key="child.url">
                    <SidebarRecordRow :row="child" :place="place" :depth="depth + 1" />
                </template>
            </template>
        </div>
    </template>
</template>
