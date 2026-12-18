<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { TabItem } from "@components/display/tabs";
import type { PageLinkData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * A page's views under its header as tabs that open their page, such as Images beside Toolkits, each with its icon and
 * how many it holds.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    views: PageLinkData[];
}>();

// ----------[ State ]----------

const current = ref(currentHref());

// ----------[ Computed ]----------

const tabs = computed<TabItem[]>(() => props.views.map(tabOf));

// ----------[ Watchers ]----------

watch(() => props.views, () => (current.value = currentHref()));

// ----------[ Methods ]----------

function currentHref(): string {
    return props.views.find((view) => view.isCurrent)?.href ?? "";
}

function tabOf(view: PageLinkData): TabItem {
    return { key: view.href, label: view.label, icon: view.icon, count: view.count, href: view.href };
}
</script>

<template>
    <Tabs
        v-model="current"
        variant="filters"
        :has-panels="false"
        :tabs="tabs"
        :label="translate('core.frontend.list.page_views.views')"
        class="flex-none"
        data-page-views
    />
</template>
