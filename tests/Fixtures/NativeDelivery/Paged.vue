<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps<{ rows: { data: string[] } }>();
const shown = computed(() => props.rows.data.map((row) => row.trim()));
</script>

<template>
    <InfiniteScroll data="rows">
        <template v-for="row in shown" :key="row">
            <p>{{ row }}</p>
        </template>
    </InfiniteScroll>
</template>
