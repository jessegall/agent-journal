<script setup lang="ts">
/**
 * The thin bar along the top of a part of the page that loads again while its content stays, as the bar of the whole
 * page does during a visit. It stands in an element with a place of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    isLoading: boolean;
}>();
</script>

<template>
    <Transition leave-active-class="transition-opacity duration-200 ease-out" leave-to-class="opacity-0">
        <template v-if="isLoading">
            <div
                class="loading-bar pointer-events-none absolute inset-x-0 top-0 z-(--z-strip) h-0.5 bg-loading"
                role="progressbar"
                data-loading-bar
            />
        </template>
    </Transition>
</template>
