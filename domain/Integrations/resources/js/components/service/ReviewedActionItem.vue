<script setup lang="ts">
import Checkbox from "@components/form/Checkbox.vue";
import NameBlock from "@components/text/NameBlock.vue";
import type { ReviewedActionItemData } from "@generated/types/integrations";

/**
 * An action of a service with its tick, or with the reason it cannot be used.
 */

// ----------[ Setup ]----------

defineProps<{
    action: ReviewedActionItemData;
    isTicked: boolean;
}>();

const emit = defineEmits<{
    tick: [];
}>();
</script>

<template>
    <li>
        <label class="flex items-start gap-3 px-3 py-2" :class="action.reason && 'opacity-60'">
            <Checkbox
                class="mt-0.5"
                :model-value="!action.reason && isTicked"
                :disabled="!!action.reason"
                @update:model-value="emit('tick')"
            />
            <NameBlock>
                <template #title>{{ action.label }}</template>
                <template #subline>{{ action.reason ?? action.line }}</template>
            </NameBlock>
        </label>
    </li>
</template>
