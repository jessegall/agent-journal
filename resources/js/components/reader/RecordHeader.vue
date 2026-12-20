<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import RecordBack from "@components/reader/RecordBack.vue";
import RecordClose from "@components/reader/RecordClose.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { IconStatus, MenuData, MenuReferenceData } from "@/generated/types/core";

/**
 * A record's header on one line, as high as the header of the list beside it: its icon showing its state, its kind and
 * number, its title cut short with its menu directly after it, then its actions and Close.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    meta?: string;
    icon?: IconName;
    iconStatus?: IconStatus | null;
    contextMenu?: MenuReferenceData | null;
    menu?: MenuData | null;
}>();
</script>

<template>
    <header
        class="flex h-11 flex-none items-center gap-2 border-b border-line bg-bg pr-2 pl-6 @max-2xl:pl-2"
        data-record-header
    >
        <RecordBack />
        <template v-if="icon">
            <span class="grid flex-none text-text-3 [--icon-cut:var(--bg)]">
                <Icon :name="icon" :size="16" :state="iconStatus" />
            </span>
        </template>
        <template v-if="meta">
            <span class="flex-none text-field whitespace-nowrap text-text-3 @max-2xl:hidden">{{ meta }}</span>
        </template>
        <h2 class="min-w-0 truncate text-empty font-semibold text-text">{{ title }}</h2>
        <template v-if="contextMenu">
            <ItemMenuButton :mark="contextMenu.mark" :subject="title" :menu="menu" round />
        </template>
        <span class="flex-1" />
        <div class="flex flex-none items-center gap-1" data-reader-actions><slot /></div>
        <RecordClose />
    </header>
</template>
