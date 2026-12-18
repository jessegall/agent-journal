<script setup lang="ts">
/**
 * A title in the colour of the place it stands in, with a quiet line of explanation below it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line?: string | null;
}>();
</script>

<template>
    <div class="flex flex-col gap-0.5">
        <span>{{ title }}</span>
        <template v-if="line">
            <span class="text-small font-normal text-text-3">{{ line }}</span>
        </template>
    </div>
</template>
