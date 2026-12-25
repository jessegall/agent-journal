<script setup lang="ts">
/**
 * The bars that stand in for a paragraph while it is read, each as wide as the class it is given.
 */

// ----------[ Setup ]----------

defineProps<{
    widths: string[];
}>();
</script>

<template>
    <div class="flex flex-col gap-3">
        <template v-for="width in widths" :key="width">
            <div class="h-3 rounded-[4px] bg-skel" :class="width" />
        </template>
    </div>
</template>
