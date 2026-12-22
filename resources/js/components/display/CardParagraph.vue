<script setup lang="ts">
/** A paragraph under the title of a card. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <p class="px-3 pt-0.5 pb-3 text-body wrap-anywhere text-text-2" v-text="text" />
</template>
