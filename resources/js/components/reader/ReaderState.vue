<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ReaderStateData } from "@/generated/types/core";

/**
 * The state of the record in a reader's head, which leads somewhere when its word names what it waits for.
 */

// ----------[ Setup ]----------

defineProps<{
    state: ReaderStateData;
}>();
</script>

<template>
    <template v-if="state.href">
        <Link :href="state.href" preserve-scroll preserve-state data-reader-state>
            <StateBadge :label="state.label" :tone="state.tone" />
        </Link>
    </template>
    <template v-else>
        <StateBadge :label="state.label" :tone="state.tone" />
    </template>
</template>
