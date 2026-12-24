<script setup lang="ts">
import { ref, useId } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Checkbox from "@components/form/Checkbox.vue";
import { translate } from "@shared/translate";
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
            <template v-if="isOpen">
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
        </div>
        <IconButton
            icon="chevron"
            size="sm"
            :icon-size="12"
            :label="translate('integrations.frontend.proposal_review.more', { name: action.label })"
            :tooltip="false"
            :expanded="isOpen"
            :class="{ 'rotate-90': isOpen }"
            data-action-more
            @click="isOpen = !isOpen"
        />
    </li>
</template>
