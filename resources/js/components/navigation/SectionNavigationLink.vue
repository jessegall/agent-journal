<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { LinkNoteTone, SectionLinkData } from "@/generated/types/core";

/**
 * One link of the section navigation: its label, its note at the right, and the brand's bar when it is open.
 */

// ----------[ Setup ]----------

defineProps<{
    link: SectionLinkData;
}>();

const NOTE_CLASSES: Record<LinkNoteTone, string> = {
    muted: "text-text-3",
    faint: "text-text-4",
    good: "text-tone-good",
};

// ----------[ Methods ]----------

function noteClass(tone: LinkNoteTone | null): string {
    return tone ? NOTE_CLASSES[tone] : NOTE_CLASSES.muted;
}
</script>

<template>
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
            <span class="flex flex-none items-center gap-1.5 text-small font-normal" :class="noteClass(link.noteTone)">
                <template v-if="link.noteTone === 'good'">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
                </template>
                {{ link.note }}
            </span>
        </template>
    </Link>
</template>
