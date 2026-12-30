<script setup lang="ts">
import { computed } from "vue";
import LandingLines from "@components/list/LandingLines.vue";
import WayCards from "@components/list/WayCards.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ListLandingData, WayData } from "@/generated/types/core";

/**
 * What shows beside a list while none of its records is chosen: a line of counts, a card for every way to add, then
 * what needs you, what runs now and what changed. Its empty bar carries on the line of the list's header. A page that
 * names a component of its own has that drawn in place of it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    landing: ListLandingData;
    cards: readonly WayData[];
}>();

// ----------[ Computed ]----------

const drawnComponent = computed(() => (props.landing.component ? pageComponent(props.landing.component) : null));
</script>

<template>
    <template v-if="drawnComponent"><component :is="drawnComponent" v-bind="landing" /></template>
    <template v-else>
        <section class="flex min-h-full flex-col" data-list-landing>
            <div class="h-11 flex-none border-b border-line" />
            <div class="flex flex-col gap-5 px-6 py-5">
                <template v-if="landing.line">
                    <p class="text-body text-text-3 tabular-nums" data-list-landing-line>{{ landing.line }}</p>
                </template>
                <template v-if="cards.length > 0">
                    <WayCards :ways="cards" />
                </template>
                <template v-for="section in landing.sections" :key="section.title">
                    <LandingLines :section="section" />
                </template>
            </div>
        </section>
    </template>
</template>
