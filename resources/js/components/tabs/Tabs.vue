<script setup lang="ts">
import { computed, provide, useId } from "vue";
import TabList from "@components/tabs/TabList.vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tab from "@components/tabs/Tab.vue";
import { tabsKey } from "@components/display/tabs";
import type { TabItem } from "@components/display/tabs";

/** Whether the tabs hold their own panels; a strip of tabs that are pages of their own holds none. */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        fill?: boolean;
        tabs?: readonly TabItem[];
        label?: string;
        variant?: "inline" | "pagehead" | "filters" | "toolbar" | "bare";
        line?: "brand" | "quiet";
        keepsPageState?: boolean;
        hasPanels?: boolean;
    }>(),
    {
        tabs: () => [],
        label: undefined,
        variant: "inline",
        line: "brand",
        keepsPageState: false,
        hasPanels: true,
    },
);

const emit = defineEmits<{
    close: [key: string];
}>();

const active = defineModel<string>({ required: true });

// ----------[ Composables ]----------

const idPrefix = useId();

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
});
</script>

<template>
    <div
        class="flex"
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
        </TabList>
        <slot v-if="hasPanels" name="panels">
            <template v-for="tab in tabs" :key="tab.key">
                <TabPanel :value="tab.key" :scroll="fill">
                    <slot :name="tab.key" />
                </TabPanel>
            </template>
        </slot>
    </div>
</template>
