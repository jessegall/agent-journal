<script setup lang="ts">
import LandingLines from "@components/list/LandingLines.vue";
import WayCards from "@components/list/WayCards.vue";
import type { ListLandingData } from "@/generated/types/core";

/**
 * What shows beside a list while none of its records is chosen: a line of counts, a card for every way to add, then
 * what needs you, what runs now and what changed. Its empty bar carries on the line of the list's header.
 */

// ----------[ Setup ]----------

defineProps<{
    landing: ListLandingData;
}>();
</script>

<template>
    <section class="flex min-h-full flex-col" data-list-landing>
        <div class="h-11 flex-none border-b border-line" />
        <div class="flex flex-col gap-5 px-6 py-5">
            <template v-if="landing.line">
                <p class="text-body text-text-3 tabular-nums" data-list-landing-line>{{ landing.line }}</p>
            </template>
            <template v-if="landing.ways.length > 0">
                <WayCards :ways="landing.ways" />
            </template>
            <template v-for="section in landing.sections" :key="section.title">
                <LandingLines :section="section" />
            </template>
        </div>
    </section>
</template>
