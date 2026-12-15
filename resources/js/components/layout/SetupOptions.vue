<script setup lang="ts">
import ActionCard from "@components/list/ActionCard.vue";
import type { SetupOptionData } from "@generated/types/core";

/**
 * The ways on from a setup step or a dialog, each a card.
 */

// ----------[ Setup ]----------

defineProps<{
    options: SetupOptionData[];
    label: string;
}>();

const emit = defineEmits<{
    choose: [option: SetupOptionData];
}>();
</script>

<template>
    <nav class="flex w-full flex-col gap-2.5" :aria-label="label" data-setup-options>
        <template v-for="option in options" :key="option.choice">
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
