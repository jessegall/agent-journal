<script setup lang="ts">
import ActionCard from "@components/list/ActionCard.vue";
import type { SetupStepLayoutData, SetupOptionData } from "@generated/types/core";

/**
 * The ways on from a setup step, each a card.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
}>();

const emit = defineEmits<{
    choose: [option: SetupOptionData];
}>();
</script>

<template>
    <nav class="flex w-full flex-col gap-2.5" :aria-label="layout.title" data-setup-options>
        <template v-for="option in layout.options" :key="option.choice">
            <ActionCard
                :icon="option.icon"
                :title="option.title"
                :line="option.line"
                :data-setup-option="option.choice"
                @click="emit('choose', option)"
            />
        </template>
    </nav>
</template>
