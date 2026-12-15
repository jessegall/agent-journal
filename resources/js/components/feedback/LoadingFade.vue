<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Its content, faded out with a spinner in its place while it loads, and faded in again once it is there.
 */

// ----------[ Setup ]----------

defineProps<{
    loading: boolean;
}>();
</script>

<template>
    <div class="relative h-full min-h-0" :aria-busy="loading || undefined" data-loading-fade>
        <div class="h-full min-h-0 transition-opacity duration-200" :class="loading ? 'opacity-0' : 'opacity-100'">
            <slot />
        </div>
        <template v-if="loading">
            <div class="absolute inset-0 grid place-items-center text-text-3" data-loading-spinner>
                <Spinner size="lg" />
            </div>
        </template>
    </div>
</template>
