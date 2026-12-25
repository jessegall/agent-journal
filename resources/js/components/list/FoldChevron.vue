<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The chevron at the end of a head that folds: it points down while what is under the head shows.
 */

// ----------[ Setup ]----------

defineProps<{
    isOpen: boolean;
}>();
</script>

<template>
    <span
        class="relative text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
        :class="{ 'rotate-90': isOpen }"
    >
        <Icon name="chevron" :size="12" />
    </span>
</template>
