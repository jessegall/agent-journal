<script setup lang="ts">
import { computed, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoldChevron from "@components/list/FoldChevron.vue";
import { useCurrentNavigation } from "@/composables/useCurrentNavigation";
import { useGroupFolds } from "@shared/useGroupFolds";
import type { NavigationRowData } from "@/generated/types/all";
import SidebarRow from "./SidebarRow.vue";
import SidebarRowSign from "./SidebarRowSign.vue";

/**
 * A row of records in the sidebar, with the rows under it. The name opens its page and the arrow beside it folds the rows
 * under it, which stay as the user left them, kept in the browser, and open once one of them is open. The collapsed sidebar
 * shows no rows under a row, and marks it while one of those is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    row: NavigationRowData;
    place: string;
    isMini: boolean;
    depth: number;
}>();

const FOLDS = "sidebar-row";

// ----------[ Composables ]----------

const { currentUrl } = useCurrentNavigation();
const { isOpen, setOpen } = useGroupFolds(FOLDS, () => [folding.value], { hasOthers: true });

// ----------[ Computed ]----------

const folding = computed(() => ({ key: `${props.place}:${props.row.url}`, isFolded: true }));
const isShown = computed(() => isOpen(folding.value));
const isFolding = computed(() => props.row.rows.length > 0 && !props.isMini);
const holdsCurrent = computed(() => props.row.rows.some(({ url }) => url === currentUrl.value));

const hoverText = computed(() => {
    if (!props.isMini) return props.row.hint ?? undefined;

    return props.row.hint === null ? props.row.label : `${props.row.label}, ${props.row.hint}`;
});

const contentId = computed(() => `${FOLDS}-${folding.value.key}`);

// ----------[ Watchers ]----------

watch(
    holdsCurrent,
    (holds) => {
        if (holds) setOpen(folding.value.key, true);
    },
    { immediate: true },
);

// ----------[ Methods ]----------

function toggle(): void {
    setOpen(folding.value.key, !isShown.value);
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
        >
            <SidebarRowSign :row="row" :is-mini="isMini" />
        </SidebarRow>
        <template v-if="isFolding">
            <BaseButton
                class="absolute top-0 right-0 flex size-7 items-center justify-center rounded-button hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:size-11"
                :aria-label="row.label"
                :aria-expanded="isShown"
                :aria-controls="contentId"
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
                <SidebarRecordRow
                    v-for="child in row.rows"
                    :key="child.url"
                    :row="child"
                    :place="place"
                    :is-mini="isMini"
                    :depth="depth + 1"
                />
            </template>
        </div>
    </template>
</template>
