<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { LinkNoteTone, SectionLinkGroupData } from "@/generated/types/core";

/**
 * A column of labelled groups of links to the sections of a page, such as the settings, the open one marked the way the
 * app's sidebar marks the current page: the selection colour, weight 500 and the brand's bar at its edge.
 */

// ----------[ Setup ]----------

defineProps<{
    groups: SectionLinkGroupData[];
    label: string;
}>();

// ----------[ Methods ]----------

function noteClass(tone: LinkNoteTone | null): string {
    return tone === "faint" ? "text-text-4" : "text-text-3";
}
</script>

<template>
    <nav :aria-label="label" data-section-navigation>
        <template v-for="(group, index) in groups" :key="group.label">
            <p
                class="px-4.5 pb-1.5 text-[10.5px] font-semibold tracking-[0.06em] text-text-3 uppercase"
                :class="index === 0 ? 'pt-3.5' : 'pt-4.5'"
            >
                {{ group.label }}
            </p>
            <ul class="m-0 flex list-none flex-col gap-px px-2">
                <template v-for="link in group.links" :key="link.href">
                    <li class="relative">
                        <Link
                            :href="link.href"
                            :aria-current="link.isCurrent ? 'page' : undefined"
                            class="flex h-8 items-center gap-2 rounded-[7px] px-2.5 text-body text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=page]:bg-sel aria-[current=page]:font-medium aria-[current=page]:text-text"
                        >
                            <template v-if="link.isCurrent">
                                <span
                                    aria-hidden="true"
                                    data-current-marker
                                    class="absolute inset-y-2 -left-2 w-0.5 rounded-full bg-brand"
                                ></span>
                            </template>
                            <span class="min-w-0 flex-1 truncate">{{ link.label }}</span>
                            <template v-if="link.note">
                                <span class="flex-none text-small font-normal" :class="noteClass(link.noteTone)">
                                    {{ link.note }}
                                </span>
                            </template>
                        </Link>
                    </li>
                </template>
            </ul>
        </template>
    </nav>
</template>
