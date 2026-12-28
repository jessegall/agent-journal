<script setup lang="ts">
import { computed, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoldChevron from "@components/list/FoldChevron.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import { useGroupFolds } from "@shared/useGroupFolds";
import type { NavigationGroupData } from "@/generated/types/all";
import SidebarRow from "./SidebarRow.vue";

/**
 * A group of the sidebar with what stands in it. One with an icon is a row that folds its pages away, and opens once one of
 * them is open. One without is a heading above its rows, which show until a user folds it. The browser keeps either as the
 * user left it. The folded sidebar leaves the heading out and shows its rows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    group: NavigationGroupData;
    isMini: boolean;
    holdsCurrent: boolean;
}>();

const FOLDS = "sidebar-group";

// ----------[ Composables ]----------

const { isOpen, setOpen } = useGroupFolds(FOLDS, () => [folding.value], { hasOthers: true });

// ----------[ Computed ]----------

const isHeading = computed(() => props.group.icon === null);
const folding = computed(() => ({ key: props.group.key, isFolded: !isHeading.value }));
const isShown = computed(() => isOpen(folding.value) || (isHeading.value && props.isMini));
const contentId = computed(() => `${FOLDS}-${props.group.key}`);

// ----------[ Watchers ]----------

watch(
    () => props.holdsCurrent,
    (holdsCurrent) => {
        if (holdsCurrent) setOpen(props.group.key, true);
    },
    { immediate: true },
);

// ----------[ Methods ]----------

function toggle(): void {
    setOpen(props.group.key, !isOpen(folding.value));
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
