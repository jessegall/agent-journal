<script setup lang="ts">
import { computed, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoldChevron from "@components/list/FoldChevron.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import { useMenuFolds } from "@/composables/useMenuFolds";
import { useGroupFolds } from "@shared/useGroupFolds";
import type { NavigationGroupData } from "@/generated/types/all";
import { useSidebarMini } from "./sidebarMini";
import SidebarRow from "./SidebarRow.vue";

/**
 * A group of the sidebar with what stands in it. One with an icon is a row that holds its pages: they show while one of
 * them is open, and a press on it keeps them open or closes them. One without is a heading above its rows, which show
 * until a user folds it, kept in the browser. The folded sidebar leaves the heading out and shows its rows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    group: NavigationGroupData;
    holdsCurrent: boolean;
}>();

const FOLDS = "sidebar-group";

// ----------[ Composables ]----------

const { isOpen, setOpen } = useGroupFolds(FOLDS, () => [folding.value], { hasOthers: true });
const folds = useMenuFolds();
const isMini = useSidebarMini();

// ----------[ Computed ]----------

const isHeading = computed(() => props.group.icon === null);
const folding = computed(() => ({ key: props.group.key, isFolded: false }));
const foldKey = computed(() => `group:${props.group.key}`);

const isShown = computed(() => {
    if (!isHeading.value) return folds.isShown(foldKey.value, props.holdsCurrent);

    return isOpen(folding.value) || isMini.value;
});

const contentId = computed(() => `${FOLDS}-${props.group.key}`);

// ----------[ Watchers ]----------

watch(
    () => props.holdsCurrent,
    (holdsCurrent) => {
        if (holdsCurrent && isHeading.value) setOpen(props.group.key, true);
    },
    { immediate: true },
);

// ----------[ Methods ]----------

function toggle(): void {
    if (isHeading.value) {
        setOpen(props.group.key, !isOpen(folding.value));
    } else {
        folds.pressArrow(foldKey.value, props.holdsCurrent);
    }
}
</script>

<template>
    <template v-if="group.icon">
        <SidebarRow
            :icon="group.icon"
            :label="group.label"
            :is-mini="isMini"
            :aria-expanded="isShown"
            :aria-controls="contentId"
            :data-fold-key="foldKey"
            data-navigation-group
            @click="toggle"
        >
            <template v-if="!isMini">
                <FoldChevron :is-open="isShown" />
            </template>
        </SidebarRow>
    </template>
    <template v-else-if="!isMini">
        <BaseButton
            class="flex h-7 flex-none items-center gap-1.5 rounded-button px-2 text-left hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:px-3"
            :aria-expanded="isShown"
            :aria-controls="contentId"
            data-navigation-group
            @click="toggle"
        >
            <GroupLabel class="min-w-0 flex-1 truncate font-medium">{{ group.label }}</GroupLabel>
            <FoldChevron :is-open="isShown" />
        </BaseButton>
    </template>
    <div :id="contentId" class="flex flex-none flex-col gap-px max-[760px]:gap-0">
        <template v-if="isShown">
            <slot />
        </template>
    </div>
</template>
