<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * What a dialog shows while its content loads: one spinner in the middle of a body of the default height.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();
</script>

<template>
    <div class="flex h-48 items-center justify-center" role="status" :aria-label="label" data-dialog-loading>
        <Spinner size="md" />
    </div>
</template>
