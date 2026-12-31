<script setup lang="ts">
import { computed, inject, nextTick, onMounted, onUpdated, useTemplateRef, watch } from "vue";
import { tabsKey } from "@components/display/tabs";

/**
 * Scrolls the band sideways until the chosen tab shows whole. Only the band moves, never the page around it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label?: string;
    variant?: "inline" | "pagehead" | "filters" | "toolbar" | "bare" | "even";
}>();

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
let tabCount = 0;

// ----------[ Composables ]----------

const group = inject(tabsKey, null);

// ----------[ Computed ]----------

const tabGap = computed(() => (props.variant === "toolbar" ? "gap-1" : "gap-4"));

// ----------[ Watchers ]----------

watch(() => group?.active.value, showChosenTab, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(() => {
    setEntryTarget();
    showChosenTabWhenTabsChange();
});

onUpdated(() => {
    setEntryTarget();
    showChosenTabWhenTabsChange();
});

// ----------[ Methods ]----------

function setEntryTarget(): void {
    const tabs = Array.from(list.value?.querySelectorAll<HTMLElement>('[role="tab"]') ?? []);
    const entry = tabs.find((tab) => tab.getAttribute("aria-selected") === "true") ?? tabs[0];
    for (const tab of tabs) tab.tabIndex = tab === entry ? 0 : -1;
}

function showChosenTab(): void {
    const band = list.value;
    const tab = band?.querySelector<HTMLElement>('[role="tab"][aria-selected="true"]');
    if (!band || !tab) return;

    const bandBox = band.getBoundingClientRect();
    const tabBox = tab.getBoundingClientRect();
    if (tabBox.left < bandBox.left) band.scrollLeft += tabBox.left - bandBox.left;
    else if (tabBox.right > bandBox.right) band.scrollLeft += tabBox.right - bandBox.right;
}

function showChosenTabWhenTabsChange(): void {
    const count = list.value?.querySelectorAll('[role="tab"]').length ?? 0;
    if (count !== tabCount) showChosenTab();
    tabCount = count;
}

async function move(event: KeyboardEvent): Promise<void> {
    const tabs = [...(list.value?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [])];
    const focused = tabs.indexOf(event.target as HTMLElement);
    const current = focused === -1 ? tabs.findIndex((tab) => tab.getAttribute("aria-selected") === "true") : focused;
    const last = tabs.length - 1;
    const targets: Record<string, number> = {
        ArrowRight: current === last ? 0 : current + 1,
        ArrowLeft: current <= 0 ? last : current - 1,
        Home: 0,
        End: last,
    };

    if (!(event.key in targets) || last < 0) {
        return;
    }

    event.preventDefault();
    tabs[targets[event.key]].click();
    await nextTick();
    tabs[targets[event.key]].focus();
}
</script>

<template>
    <div
        ref="list"
        role="tablist"
        :aria-label="label"
        class="flex"
        :class="[
            variant === 'bare' || variant === 'toolbar' || variant === 'even' ? '' : `shrink-0 ${tabGap}`,
            {
                inline: 'mt-2.5 items-end border-b border-line px-settings',
                pagehead: 'h-13 items-center',
                filters: 'border-b border-line px-4',
                even: 'border-b border-line [&_[role=tab]]:h-11 [&_[role=tab]]:w-full [&_[role=tab]]:justify-center [&>*]:flex-1',
                toolbar: `h-full min-w-0 items-stretch overflow-x-auto [scrollbar-width:none] ${tabGap} [&_[role=tab]]:px-2 [&_[role=tab]]:py-0 [&>div]:items-stretch`,
                bare: '-my-1 min-w-0 items-stretch overflow-x-auto py-1 [scrollbar-width:none]',
            }[variant ?? 'inline'],
        ]"
        @keydown="move"
    >
        <slot />
    </div>
</template>
