<script setup lang="ts">
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import CenteredState from "@components/layout/CenteredState.vue";

/**
 * A page or dialog that waits for something: a spinner over what it waits for.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <CenteredState class="text-center" role="status">
        <Spinner size="lg" class="text-brand" />
        <OutcomeText>{{ text }}</OutcomeText>
    </CenteredState>
</template>
