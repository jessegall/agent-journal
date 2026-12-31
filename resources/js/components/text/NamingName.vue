<script setup lang="ts">
/**
 * A name as it shows while another one is being made: in italics, with the light of work in progress passing over it.
 */

// ----------[ Setup ]----------

defineProps<{
    isNaming?: boolean;
    name?: string;
}>();
</script>

<template>
    <span :class="{ 'text-shimmer italic': isNaming }" :data-naming="isNaming || undefined">
        <slot>{{ name }}</slot>
    </span>
</template>
