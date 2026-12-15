<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import RecordBack from "@components/reader/RecordBack.vue";
import RecordClose from "@components/reader/RecordClose.vue";
import type { ReaderStateData } from "@/generated/types/core";

/**
 * A record's header as one bar as high as the page header: its icon, kind and number, title cut to one line and state,
 * then its actions and Close. A record page shows it once its header has scrolled away, and a record that fills the page
 * shows it from the start.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    meta?: string;
    icon?: IconName;
    state?: ReaderStateData;
}>();
</script>

<template>
    <header
        class="flex h-13 flex-none items-center gap-2.5 border-b border-line bg-bg-2 pr-4 pl-6"
        data-record-header-bar
    >
        <RecordBack />
        <template v-if="icon">
            <span class="flex-none text-text-3"><Icon :name="icon" :size="16" /></span>
        </template>
        <template v-if="meta">
            <span class="flex-none text-field whitespace-nowrap text-text-3" data-reader-meta>{{ meta }}</span>
        </template>
        <h2 class="min-w-0 truncate text-[14px] font-semibold text-text">{{ title }}</h2>
        <template v-if="state">
            <StateBadge class="flex-none" v-bind="state" />
        </template>
        <span class="flex-1" />
        <slot name="actions" />
        <RecordClose />
    </header>
</template>
