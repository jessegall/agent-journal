<script setup lang="ts">
import ListGroup from "@components/list/ListGroup.vue";
import type { ListSectionData } from "@/generated/types/core";

/**
 * The line of a section's heading in a list page, which stays in view and folds the section when it can.
 */

// ----------[ Setup ]----------

defineProps<{
    heading: ListSectionData;
    hasBand: boolean;
    isFirst: boolean;
    isUnderHeading: boolean;
    isFolding: boolean;
    isOpen: boolean;
    waitingCount: number;
}>();

const emit = defineEmits<{
    "update:open": [isOpen: boolean];
}>();

const HEADING = { role: "heading", "aria-level": 2 };
</script>

<template>
    <li class="sticky top-0 z-2" :class="{ 'mt-[7px]': !isFirst && !isUnderHeading, '-mt-0.5': isUnderHeading }">
        <div v-bind="isFolding ? HEADING : {}">
            <ListGroup
                :variant="hasBand ? 'section' : 'page'"
                :label="heading.label"
                :count="heading.total"
                :has-line="!hasBand && !isFirst"
                :is-folding="isFolding"
                :open="isOpen"
                :waiting-count="waitingCount"
                @update:open="emit('update:open', $event)"
            />
        </div>
    </li>
</template>
