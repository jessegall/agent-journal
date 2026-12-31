<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import OwnerGroupHead from "@components/list/OwnerGroupHead.vue";
import type { ListGroupData } from "@/generated/types/core";

/**
 * The line of a chat's head in a list page, with the button that hands over all its records while it is open.
 */

// ----------[ Setup ]----------

defineProps<{
    group: ListGroupData;
    isInSection: boolean;
    isFirst: boolean;
    isUnderHead: boolean;
    isOpen: boolean;
    waitingCount: number;
}>();

const emit = defineEmits<{
    "update:open": [isOpen: boolean];
    foldAll: [isEveryOpen: boolean];
}>();
</script>

<template>
    <li
        :class="
            isInSection
                ? { 'mt-1': isUnderHead }
                : { 'sticky top-0 z-2': true, 'mt-[7px]': !isFirst && !isUnderHead, '-mt-0.5': isUnderHead }
        "
    >
        <div role="heading" :aria-level="isInSection ? 3 : 2">
            <OwnerGroupHead
                :group="group"
                :is-in-section="isInSection"
                :open="isOpen"
                :waiting-count="waitingCount"
                @update:open="emit('update:open', $event)"
                @fold-all="emit('foldAll', $event)"
            />
        </div>
    </li>
    <template v-if="isOpen && group.handOver">
        <li class="px-14.5 pt-2.5 pb-1" data-hand-over-all>
            <PageActionButton :action="group.handOver" />
        </li>
    </template>
</template>
