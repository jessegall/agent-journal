<script setup lang="ts">
import { computed } from "vue";
import ListGroup from "@components/list/ListGroup.vue";
import type { ListSectionData } from "@generated/types/core";
import type { PluginListItemData } from "@generated/types/plugins";
import { itemsBySection } from "@shared/listSections";
import { translate } from "@shared/translate";
import PluginRow from "./PluginRow.vue";

/**
 * The plugins of the list in columns, those that need the owner first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    items: PluginListItemData[];
    sections: ListSectionData[];
}>();

const COLUMNS =
    "grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 @min-[860px]:grid-cols-[minmax(0,1fr)_110px_130px_170px_120px_16px] @min-[860px]:px-6";

// ----------[ Computed ]----------

const groups = computed(() => itemsBySection(props.items, props.sections));
</script>

<template>
    <div>
        <div
            class="h-9 border-b border-line text-small text-text-3 @max-[860px]:hidden!"
            :class="COLUMNS"
            aria-hidden="true"
        >
            <span>{{ translate("plugins.frontend.index.plugin") }}</span>
            <span>{{ translate("plugins.frontend.index.release") }}</span>
            <span>{{ translate("plugins.frontend.index.projects") }}</span>
            <span>{{ translate("plugins.frontend.index.last_check") }}</span>
        </div>
        <template v-for="group in groups" :key="group.key">
            <section :aria-label="group.heading?.label">
                <template v-if="group.heading">
                    <ListGroup :label="group.heading.label" :count="group.heading.total" class="@min-[860px]:px-6" />
                </template>
                <template v-for="plugin in group.items" :key="plugin.key">
                    <PluginRow :plugin="plugin" :class="COLUMNS" />
                </template>
            </section>
        </template>
    </div>
</template>
