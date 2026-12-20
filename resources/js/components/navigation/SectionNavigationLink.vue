<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { SectionLinkData } from "@/generated/types/core";

/**
 * One link of the section navigation: its label, and the brand's bar when it is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    link: SectionLinkData;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ Methods ]----------

function isElsewhere(): boolean {
    return !props.link.isCurrent;
}
</script>

<template>
    <Link
        :href="link.href"
        preserve-scroll
        :on-before="isElsewhere"
        :aria-current="link.isCurrent ? 'page' : undefined"
        class="flex h-8 items-center gap-2 rounded-[7px] px-2.5 text-body text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=page]:bg-sel aria-[current=page]:font-medium aria-[current=page]:text-text"
        @click="emit('open')"
    >
        <template v-if="link.isCurrent">
            <span
                aria-hidden="true"
                data-current-marker
                class="absolute inset-y-2 -left-2 w-0.5 rounded-full bg-brand"
            ></span>
        </template>
        <span class="min-w-0 flex-1 truncate">{{ link.label }}</span>
    </Link>
</template>
