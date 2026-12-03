<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * The icon a project row leads with, in its square tile; the row's state, when it has one, sits on its corner.
 */
defineProps<{ name: IconName }>();
</script>

<template>
    <span class="relative grid size-8 shrink-0 place-items-center rounded-field border border-line bg-chip text-text-2">
        <Icon :name="name" :size="16" />
        <slot />
    </span>
</template>
