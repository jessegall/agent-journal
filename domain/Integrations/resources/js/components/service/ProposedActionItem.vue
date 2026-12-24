<script setup lang="ts">
import { ref, useId } from "vue";
import Checkbox from "@components/form/Checkbox.vue";
import ActionDetails from "./ActionDetails.vue";
import ActionOpener from "./ActionOpener.vue";
import type { ProposedActionData } from "@generated/types/integrations";

/**
 * An action an agent proposes: its tick, its name and where its request goes. Opened, it shows what it does and what it
 * takes. One that cannot be used says why.
 */

// ----------[ Setup ]----------

defineProps<{
    action: ProposedActionData;
    isTicked: boolean;
}>();

const emit = defineEmits<{
    tick: [];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const labelId = useId();
</script>

<template>
    <li class="flex items-start gap-3 px-3 py-2" data-proposed-action>
        <Checkbox
            class="mt-0.5"
            :model-value="!action.reason && isTicked"
            :disabled="!!action.reason"
            :aria-labelledby="labelId"
            @update:model-value="emit('tick')"
        />
        <div class="flex min-w-0 flex-1 flex-col" :class="action.reason && 'opacity-60'">
            <span :id="labelId" class="truncate text-field text-text">{{ action.label }}</span>
            <span class="truncate font-mono text-meta text-text-3">{{ action.request }}</span>
            <template v-if="action.reason">
                <span class="text-small text-text-3">{{ action.reason }}</span>
            </template>
            <template v-if="isOpen"><ActionDetails :action="action" /></template>
        </div>
        <ActionOpener v-model="isOpen" :name="action.label" />
    </li>
</template>
