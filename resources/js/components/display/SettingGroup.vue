<script setup lang="ts">
import Card from "@components/layout/Card.vue";

/**
 * A plain Card with the card radius that holds SettingRows: a 1px --line border and bottom margin 18. It clips
 * nothing, so a row's picker or menu opens over what is below the group. A label names the group for a screen reader.
 */
defineProps<{ label?: string }>();
</script>

<template>
    <Card tone="plain" role="group" :aria-label="label" class="mb-4.5 p-0!">
        <slot />
    </Card>
</template>
