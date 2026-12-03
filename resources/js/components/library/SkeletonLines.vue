<script setup lang="ts">
import SkeletonBar from "./SkeletonBar.vue";
defineProps<{ count: number; height?: "normal" | "tall"; label?: string }>();
</script>
<template>
    <div aria-busy="true" :aria-label="label" class="space-y-2 p-4">
        <SkeletonBar v-for="line in count" :key="line" :height="height ?? 'normal'" />
    </div>
</template>
