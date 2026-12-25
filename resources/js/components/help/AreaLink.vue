<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * A part of the help for those who build: its icon on a tile, its name and how much it holds.
 */

// ----------[ Setup ]----------

defineProps<{
    link: ReadingLinkData;
}>();
</script>

<template>
    <Link
        :href="link.href"
        class="flex min-h-17.25 items-center gap-3.5 rounded-card border border-line px-4 py-3 hover:border-border-3 focus-visible:outline-2 focus-visible:outline-focus max-[760px]:min-h-18"
        data-help-area
    >
        <template v-if="link.icon">
            <span class="grid size-8 flex-none place-items-center rounded-control bg-chip text-text">
                <Icon :name="link.icon" :size="15" />
            </span>
        </template>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-body leading-5 font-medium text-text max-[760px]:text-[15px]">
                {{ link.label }}
            </span>
            <template v-if="link.note">
                <span class="block text-small leading-5 text-text-3 max-[760px]:text-body">{{ link.note }}</span>
            </template>
        </span>
        <Icon name="chevron" :size="12" class="flex-none text-text-3" />
    </Link>
</template>
