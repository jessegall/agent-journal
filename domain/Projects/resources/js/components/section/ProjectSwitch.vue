<script setup lang="ts">
import Toggle from "@components/form/Toggle.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { ProjectSwitchData } from "@generated/types/projects";

/**
 * The switch in the head of a section, with its state in words before it. It turns once the server says so.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    state: ProjectSwitchData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <span class="flex items-center gap-2 text-small text-text-2">
        <span aria-hidden="true" v-text="state.word" />
        <Toggle
            :label="title"
            :model-value="state.isOn"
            class="relative after:absolute after:-inset-3.5"
            @update:model-value="choose(state.action)"
        />
    </span>
</template>
