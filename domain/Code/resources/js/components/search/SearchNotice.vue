<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * What stands in the middle of the search window in place of rows, with at most one button.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    text?: string;
    icon?: IconName;
    action?: string | null;
}>();

const emit = defineEmits<{
    act: [];
}>();
</script>

<template>
    <div class="flex flex-1 items-center justify-center">
        <EmptyState :title="title" :text="text" :icon="icon">
            <template v-if="action">
                <SecondaryButton @click="emit('act')">{{ action }}</SecondaryButton>
            </template>
        </EmptyState>
    </div>
</template>
