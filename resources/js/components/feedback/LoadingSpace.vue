<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A spinner in the middle of the space of what is still on its way.
 */
</script>

<template>
    <div class="grid shown-late flex-1 place-items-center p-4 text-text-3" aria-busy="true">
        <Spinner size="md" />
    </div>
</template>
