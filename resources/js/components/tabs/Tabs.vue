<script setup lang="ts">
import { computed, nextTick, provide, ref, useId, useTemplateRef } from "vue";
import TabList from "@components/tabs/TabList.vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tab from "@components/tabs/Tab.vue";
import { tabsKey } from "@components/display/tabs";
import type { TabItem } from "@components/display/tabs";
import { useTabDrag } from "@components/tabs/useTabDrag";
import { translate } from "@shared/translate";

/**
 * Whether the tabs hold their own panels; a strip of tabs that are pages of their own holds none. Reorderable tabs are
 * dragged or moved with Ctrl+Shift+Page Up and Page Down, and the list says which tab went before which.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        fill?: boolean;
        tabs?: readonly TabItem[];
        label?: string;
        variant?: "inline" | "pagehead" | "filters" | "toolbar" | "bare" | "even";
        line?: "brand" | "quiet";
        keepsPageState?: boolean;
        hasPanels?: boolean;
        reorderable?: boolean;
    }>(),
    {
        tabs: () => [],
        label: undefined,
        variant: "inline",
        line: "brand",
        keepsPageState: false,
        hasPanels: true,
        reorderable: false,
    },
);

const emit = defineEmits<{
    close: [key: string];
    move: [key: string, before: string | null];
}>();

const active = defineModel<string>({ required: true });

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");
const announcement = ref("");

// ----------[ Composables ]----------

const idPrefix = useId();

const drag = useTabDrag(root, {
    isEnabled: () => props.reorderable,
    move: (key, before) => emit("move", key, before),
});

// ----------[ Lifecycle ]----------

provide(tabsKey, {
    active,
    select: (value) => (active.value = value),
    close: (value) => emit("close", value),
    tabId: (value) => `${idPrefix}-tab-${value}`,
    panelId: (value) => `${idPrefix}-panel-${value}`,
    line: computed(() => props.line),
    hasLeastWidth: computed(() => props.variant === "toolbar"),
    keepsPageState: computed(() => props.keepsPageState),
    isReorderable: computed(() => props.reorderable),
    moveBy,
});

// ----------[ Methods ]----------

async function moveBy(key: string, step: -1 | 1): Promise<void> {
    const all = [...(root.value?.querySelectorAll<HTMLElement>("[data-tab-key]") ?? [])];
    const tab = all.find((element) => element.dataset.tabKey === key);

    if (tab === undefined) return;

    const row = all.filter(
        (element) =>
            element.hasAttribute("data-tab-draggable") &&
            element.hasAttribute("data-tab-pinned") === tab.hasAttribute("data-tab-pinned"),
    );
    const to = row.indexOf(tab) + step;

    if (to < 0 || to >= row.length) return;

    const next = step === -1 ? row[to] : all[all.indexOf(row[to]) + 1];
    const label = tab.querySelector('[role="tab"]')?.textContent?.trim() ?? "";

    emit("move", key, next?.dataset.tabKey ?? null);
    announcement.value = translate("core.frontend.tabs.moved", { label, position: to + 1, count: row.length });
    await nextTick();
    document.getElementById(`${idPrefix}-tab-${key}`)?.focus();
}
</script>

<template>
    <div
        ref="root"
        class="flex"
        @pointerdown="drag.press"
        :class="{
            'min-w-0': variant === 'bare',
            'flex-col': variant !== 'bare' && variant !== 'toolbar',
            'min-h-0 flex-1': fill,
        }"
    >
        <TabList :variant="variant" :label="label">
            <slot name="tabs">
                <template v-for="tab in tabs" :key="tab.key">
                    <Tab
                        :value="tab.key"
                        :label="tab.label"
                        :icon="tab.icon"
                        :count="tab.count"
                        :closable="tab.closable"
                        :href="tab.href"
                        :only="tab.only"
                    />
                </template>
            </slot>
            <slot name="end" />
        </TabList>
        <template v-if="reorderable">
            <span class="sr-only" aria-live="polite">{{ announcement }}</span>
        </template>
        <template v-if="hasPanels">
            <slot name="panels">
                <template v-for="tab in tabs" :key="tab.key">
                    <TabPanel :value="tab.key" :scroll="fill">
                        <slot :name="tab.key" />
                    </TabPanel>
                </template>
            </slot>
        </template>
    </div>
</template>
