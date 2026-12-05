<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";

defineProps<{ label: string }>();
</script>

<template>
    <div :aria-label="label" aria-busy="true">
        <template v-for="problem in 3" :key="problem">
            <div class="grid grid-cols-[1.125rem_1fr] gap-x-2.5 border-t border-border py-4 first:border-t-0">
                <SkeletonBar height="icon" />
                <div class="min-w-0 space-y-1.5">
                    <SkeletonBar height="item" width="56%" />
                    <SkeletonBar height="argument" width="25%" />
                    <SkeletonLines bare height="argument" :count="2" />
                </div>
            </div>
        </template>
    </div>
</template>
