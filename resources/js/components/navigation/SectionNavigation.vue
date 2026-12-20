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

const emit = defineEmits<{
    open: [];
}>();
</script>

<template>
    <nav :aria-label="label" data-section-navigation>
        <template v-for="(group, index) in groups" :key="group.label">
            <p
                class="px-4.5 pb-2 text-small text-text-3 select-none"
                :class="index === 0 ? 'pt-3.5' : 'mt-3 border-t border-line pt-4'"
            >
                {{ group.label }}
            </p>
            <ul class="m-0 flex list-none flex-col gap-px px-2">
                <template v-for="link in group.links" :key="link.href">
                    <li class="relative">
                        <SectionNavigationLink :link="link" @open="emit('open')" />
                    </li>
                </template>
            </ul>
        </template>
    </nav>
</template>
