<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import HistoryEntry from "./HistoryEntry.vue";
import MetaLine from "./MetaLine.vue";

defineProps<{ label: string; proof?: boolean }>();
</script>

<template>
    <ol class="flex flex-col gap-2" :aria-label="label" aria-busy="true">
        <template v-for="entry in 3" :key="entry">
            <HistoryEntry aria-hidden="true">
                <SkeletonBar v-if="proof" height="item" width="56%" />
                <MetaLine>
                    <SkeletonBar height="argument" width="72px" />
                    <SkeletonBar height="argument" width="48px" />
                    <SkeletonBar height="argument" width="32px" />
                </MetaLine>
                <SkeletonBar height="item" :width="entry === 2 ? '66%' : '84%'" />
                <SkeletonBar v-if="proof" height="argument" width="48%" />
            </HistoryEntry>
        </template>
    </ol>
</template>
