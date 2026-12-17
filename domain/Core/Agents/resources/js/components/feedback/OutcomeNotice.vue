<script setup lang="ts">
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";

/**
 * How something ended, in the middle of a dialog: a mark, a title and a line under it.
 */

// ----------[ Setup ]----------

defineProps<{
    tone: "success" | "danger";
    title: string;
}>();
</script>

<template>
    <CenteredState class="text-center">
        <OutcomeMark :tone="tone">{{ tone === "success" ? "✓" : "!" }}</OutcomeMark>
        <h4 class="mt-1 font-semibold text-card text-text">{{ title }}</h4>
        <OutcomeText><slot /></OutcomeText>
        <slot name="after" />
    </CenteredState>
</template>
