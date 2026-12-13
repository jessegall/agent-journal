<script setup lang="ts">
/**
 * Where a note stands.
 */

// ----------[ Setup ]----------

defineProps<{
    isSaved: boolean;
    isShared: boolean;
    failure: string | null;
}>();
</script>

<template>
    <p>
        <span v-if="failure !== null">{{ failure }}</span>
        <span v-else-if="isShared">Shared</span>
        <span v-else-if="isSaved">Saved</span>
    </p>
    <p>
        <b v-if="isSaved">Saved</b>
        <b v-else-if="isShared">Shared</b>
        <b v-else>New</b>
    </p>
</template>
