<script setup lang="ts">
import WordedToggle from "@components/form/WordedToggle.vue";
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
    <WordedToggle :label="title" :word="state.word" :is-on="state.isOn" @turn="choose(state.action)" />
</template>
