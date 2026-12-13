<script setup lang="ts">
import { useNote } from "@/composables/useNote";

// ----------[ Setup ]----------

defineProps<{
    title: string | null;
    count?: number;
    lines: { text: string; note: string | null }[];
}>();

// ----------[ Composables ]----------

const { author } = useNote();
</script>

<template>
    <p v-if="title !== null && count !== undefined">{{ title }}{{ count }}</p>
    <template v-for="line in lines" :key="line.text">
        <p v-if="line.note === null">{{ line.text }}!</p>
    </template>
    <p v-if="author !== null">{{ author }}</p>
</template>
