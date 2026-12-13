<script setup lang="ts">
import { computed } from "vue";

/**
 * The text of a note, cut off when it is long.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    note: { text: string };
    look: string;
}>();

// ----------[ Computed ]----------

const isLong = computed(() => props.note.text.length > 80);
</script>

<template>
    <p :class="[look, { truncate: isLong }]">{{ note.text }}</p>
</template>
