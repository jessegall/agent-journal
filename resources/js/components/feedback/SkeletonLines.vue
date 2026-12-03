<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
defineProps<{ count: number; height?: "normal" | "tall"; label?: string }>();
</script>
<template>
    <div aria-busy="true" :aria-label="label" class="space-y-2 p-4">
        <template v-for="line in count" :key="line">
            <SkeletonBar :height="height ?? 'normal'" />
        </template>
    </div>
</template>
