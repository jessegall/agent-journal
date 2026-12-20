<script setup lang="ts">
import LandingLine from "@components/list/LandingLine.vue";
import type { ReaderSectionData } from "@/generated/types/core";

/**
 * One group of records beside a list, such as what waits for you: its title with how many it holds, then a line per
 * record that opens it.
 */

// ----------[ Setup ]----------

defineProps<{
    section: ReaderSectionData;
}>();
</script>

<template>
    <section class="-mx-2" data-landing-section>
        <h3 class="px-2 pb-1.5 text-field font-medium">
            {{ section.title }}
            <span class="pl-1 font-normal text-text-3 tabular-nums" data-section-count>{{ section.count }}</span>
        </h3>
        <ul role="list" class="flex flex-col gap-0.5">
            <template v-for="(line, index) in section.lines" :key="index">
                <li><LandingLine :line="line" /></li>
            </template>
        </ul>
    </section>
</template>
