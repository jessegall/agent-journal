<script setup lang="ts">
import { onMounted, useTemplateRef, watch } from "vue";
import PanelTab from "@components/tabs/PanelTab.vue";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * Goes through the panels beside a page: an icon each, and the name of the open one, which stays in view when the row
 * scrolls. The arrow keys move along them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tabs: ChildScreenTabData[];
    openKey?: string;
    label: string;
}>();

// ----------[ State ]----------

const tabList = useTemplateRef<HTMLElement>("tabList");

// ----------[ Watchers ]----------

watch(() => props.openKey, showOpenTab, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(showOpenTab);

// ----------[ Methods ]----------

function showOpenTab(): void {
    const row = tabList.value;
    const tab = row?.querySelector<HTMLElement>('[aria-selected="true"]');

    if (!row || !tab) return;

    const before = tab.offsetLeft - row.offsetLeft;
    const after = before + tab.offsetWidth - row.clientWidth;

    // Only the row scrolls: scrolling the tab into view would drag along the panel that slides in.
    row.scrollLeft = Math.max(after, Math.min(row.scrollLeft, before));
}

function moveFocus(step: number): void {
    const tabs = [...(tabList.value?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [])];
    const current = tabs.indexOf(document.activeElement as HTMLElement);

    tabs[(current + step + tabs.length) % tabs.length]?.focus();
}
</script>

<template>
    <div
        ref="tabList"
        role="tablist"
        :aria-label="label"
        class="flex min-w-0 items-center gap-0.5 overflow-x-auto [scrollbar-width:none]"
        data-page-panel-tabs
        @keydown.left.prevent="moveFocus(-1)"
        @keydown.right.prevent="moveFocus(1)"
    >
        <template v-for="tab in tabs" :key="tab.key">
            <PanelTab :tab="tab" :is-open="tab.key === openKey" />
        </template>
    </div>
</template>
