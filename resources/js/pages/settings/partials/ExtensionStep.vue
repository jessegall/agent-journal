<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ExtensionRunData } from "@/generated/types/core";

/**
 * One step of an install or removal: how it stands, its name with a note, and how long it took.
 */

// ----------[ Setup ]----------

defineProps<{
    step: ExtensionRunData["steps"][number];
}>();
</script>

<template>
    <li
        class="flex items-start gap-3 py-2 text-empty"
        :class="{
            'text-text-4': step.state === 'waiting',
            'text-text-2': step.state === 'done',
            'font-medium text-text': step.state === 'now' || step.state === 'failed',
        }"
        :data-state="step.state"
    >
        <span class="flex h-5 w-4 flex-none items-center justify-center">
            <SwitchCase :value="step.state">
                <template #done><Icon name="tick" :size="14" class="text-good" /></template>
                <template #now><Spinner size="md" /></template>
                <template #failed><Icon name="close" :size="14" class="text-danger" /></template>
                <template #default><span class="size-2.5 rounded-full border border-border-3" /></template>
            </SwitchCase>
        </span>
        <span class="min-w-0 flex-1">
            {{ step.name }}
            <template v-if="step.note">
                <span class="block text-field font-normal text-text-2">{{ step.note }}</span>
            </template>
        </span>
        <template v-if="step.took">
            <span class="text-field font-normal text-text-3 tabular-nums">{{ step.took }}</span>
        </template>
    </li>
</template>
