<script setup lang="ts">
/** Shows the newest note above the list. */

// ----------[ Setup ]----------

defineProps<{
    notes: string[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <p v-if="notes[0]" class="border-brand mx-3 mt-3 border-l-[7px] pl-3" data-newest-note>{{ notes[0] }}</p>
</template>
