<script setup lang="ts">
/**
 * The key a JSON value stands under, quoted and followed by its colon; nothing for a value of a list.
 */

// ----------[ Setup ]----------

defineProps<{
    name?: string;
}>();
</script>

<template>
    <template v-if="name">
        <span class="text-(--script-member,var(--color-sx-key))">"{{ name }}"</span>
        <span class="text-(--scheme-code-quiet,var(--color-sx-punct))">{{ ": " }}</span>
    </template>
</template>
