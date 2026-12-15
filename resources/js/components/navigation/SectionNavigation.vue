<script setup lang="ts">
import SectionNavigationLink from "@components/navigation/SectionNavigationLink.vue";
import type { SectionLinkGroupData } from "@/generated/types/core";

/**
 * A column of labelled groups of links to the sections of a page, such as the settings, the open one marked the way the
 * app's sidebar marks the current page: the selection colour, weight 500 and the brand's bar at its edge.
 */

// ----------[ Setup ]----------

defineProps<{
    groups: SectionLinkGroupData[];
    label: string;
}>();
</script>

<template>
    <nav :aria-label="label" data-section-navigation>
        <template v-for="(group, index) in groups" :key="group.label">
            <p
                class="px-4.5 pb-1.5 text-[10.5px] font-semibold tracking-[0.06em] text-text-4 uppercase"
                :class="index === 0 ? 'pt-3.5' : 'pt-4.5'"
            >
                {{ group.label }}
            </p>
            <ul class="m-0 flex list-none flex-col gap-px px-2">
                <template v-for="link in group.links" :key="link.href">
                    <li class="relative">
                        <SectionNavigationLink :link="link" />
                    </li>
                </template>
            </ul>
        </template>
    </nav>
</template>
