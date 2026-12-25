<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { ToolChoiceData } from "@/generated/types/core";

/**
 * The shapes a field of a tool takes, one of which shows its fields.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    shapes: ToolChoiceData[];
}>();

const chosen = defineModel<string>({ required: true });
</script>

<template>
    <div
        role="tablist"
        :aria-label="label"
        class="-ml-0.5 flex flex-wrap gap-0.75 pt-1.25 max-[760px]:gap-y-3.5 max-[760px]:pt-3.25"
    >
        <template v-for="shape in shapes" :key="shape.label">
            <BaseButton
                role="tab"
                :aria-selected="shape.label === chosen"
                class="flex h-7 items-center rounded-full px-2.75 font-mono text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-selected:bg-sel aria-selected:text-text max-[760px]:h-8 max-[760px]:px-3 max-[760px]:text-body"
                @click="chosen = shape.label"
            >
                {{ shape.label }}
            </BaseButton>
        </template>
    </div>
</template>
