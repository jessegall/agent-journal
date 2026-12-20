<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * One step of a path with the arrow after it.
 */
</script>

<template>
    <li class="flex min-w-0 flex-none items-center gap-2">
        <slot />
        <Icon name="chevron" :size="11" class="flex-none text-text-4" />
    </li>
</template>
