<script setup lang="ts">
import CenteredState from "@components/layout/CenteredState.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A large spinner centred in the space it is given, with the words of what is loading under it.
 */
</script>

<template>
    <CenteredState role="status">
        <Spinner large class="text-brand" />
        <p class="text-field text-text-2"><slot /></p>
    </CenteredState>
</template>
