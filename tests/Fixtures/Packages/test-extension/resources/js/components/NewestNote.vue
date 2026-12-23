<script setup lang="ts">
/** The newest note, above the list. */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

defineProps<{ notes: string[] }>();
</script>

<template>
    <p v-if="notes[0]" class="border-brand mx-3 mt-3 border-l-[7px] pl-3" data-newest-note>{{ notes[0] }}</p>
</template>
