<script setup lang="ts">
import type { ProposedActionData } from "@generated/types/integrations";

/**
 * What an action of a proposed integration does, and each value it takes.
 */

// ----------[ Setup ]----------

defineProps<{
    action: ProposedActionData;
}>();
</script>

<template>
    <div class="flex flex-col gap-1.5 pt-2 pb-0.5 text-small text-text-2" data-action-details>
        <template v-if="action.description">
            <p class="m-0 wrap-anywhere">{{ action.description }}</p>
        </template>
        <template v-for="field in action.fields" :key="field.name">
            <p class="m-0 flex gap-3">
                <span class="font-mono text-meta leading-[1.5] wrap-anywhere">{{ field.name }}</span>
                <span class="text-text-3">{{ field.type }}</span>
            </p>
        </template>
    </div>
</template>
