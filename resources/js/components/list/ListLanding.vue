<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import WayCards from "@components/list/WayCards.vue";
import type { ListLandingData } from "@/generated/types/core";

/**
 * What shows beside a list while none of its records is chosen: its title with a line of counts, a card for
 * every way to add, then what needs you, what runs now and what changed.
 */

// ----------[ Setup ]----------

defineProps<{
    landing: ListLandingData;
}>();
</script>

<template>
    <section class="flex flex-col gap-6.5 pt-5 pb-7" data-list-landing>
        <div class="flex flex-col gap-3 px-6">
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5">
                <h2 class="text-reader font-semibold text-text">{{ landing.title }}</h2>
                <template v-if="landing.line">
                    <span class="text-field text-text-3" data-list-landing-line>{{ landing.line }}</span>
                </template>
            </div>
            <template v-if="landing.ways.length > 0">
                <WayCards :ways="landing.ways" />
            </template>
        </div>
        <template v-for="section in landing.sections" :key="section.title">
            <TitledSection :title="section.title" :level="3" :count="section.count" compact is-inset>
                <ReaderLines :lines="section.lines" is-inset />
            </TitledSection>
        </template>
    </section>
</template>
