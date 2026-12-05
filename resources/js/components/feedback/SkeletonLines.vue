<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import { computed } from "vue";

const props = defineProps<{
    count: number;
    height?: "normal" | "tall" | "item" | "argument";
    label?: string;
    bare?: boolean;
    widths?: readonly string[];
}>();

const WIDTHS = ["88%", "64%", "81%", "52%"];
const lengths = computed(() => props.widths ?? WIDTHS);
</script>
<template>
    <div :aria-busy="true" :aria-label="label" class="space-y-2" :class="{ 'p-4': !bare }">
        <template v-for="line in count" :key="line">
            <SkeletonBar :height="height ?? 'normal'" :width="lengths[(line - 1) % lengths.length]" />
        </template>
    </div>
</template>
