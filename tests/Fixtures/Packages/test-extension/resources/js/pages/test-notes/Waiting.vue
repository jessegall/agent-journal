<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import PageRecordCard from "@domain/chat/exports/PageRecordCard.vue";
import type { RecordCardData } from "@domain/chat/exports/types";

/** Two records that wait, each decided on in place. */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    firstCards: RecordCardData[];
    secondCards: RecordCardData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <PageHeader :title="title" />
        <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-4" scroll-region>
            <template v-for="card in firstCards" :key="card.href">
                <PageRecordCard :card="card" />
            </template>
            <template v-for="card in secondCards" :key="card.href">
                <PageRecordCard :card="card" />
            </template>
        </div>
    </div>
</template>
