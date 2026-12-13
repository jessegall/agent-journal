<script setup lang="ts">
/**
 * The text of a note, cut off when it is long.
 */

// ----------[ Props ]----------

defineProps<{ note: { text: string }; isLong: boolean; look: string }>();
</script>

<template>
    <p :class="[look, { truncate: isLong }]">{{ note.text }}</p>
</template>
