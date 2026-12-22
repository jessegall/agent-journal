<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Its content, faded out smoothly with a small spinner in its place while it loads, so no old content shows; both begin
 * after half a second, so a load over a slow line still shows nothing of it and the page comes in once.
 */

// ----------[ Setup ]----------

defineProps<{
    loading: boolean;
}>();
</script>

<template>
    <div class="relative h-full min-h-0" :aria-busy="loading || undefined" data-loading-fade>
        <div
            class="h-full min-h-0 transition-opacity duration-200 ease-out"
            :class="loading ? 'opacity-0 delay-500' : 'opacity-100'"
        >
            <slot />
        </div>
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out delay-700"
            leave-active-class="transition-opacity duration-150 ease-out"
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
        >
            <template v-if="loading">
                <div class="absolute inset-0 grid place-items-center text-text-3" data-loading-spinner>
                    <Spinner size="md" />
                </div>
            </template>
        </Transition>
    </div>
</template>
