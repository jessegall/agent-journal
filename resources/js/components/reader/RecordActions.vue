<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";

/**
 * The actions in a record's header: the record's leading actions as buttons, the main one first, what the page adds in
 * the slot, which may be the main one, and the menu that holds every action.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    hasPagePrimary?: boolean;
}>();

// ----------[ Computed ]----------

const leadingActions = computed(() => leadingActionsOf(props.reader.menu));

// ----------[ Methods ]----------

function leadingActionsOf(menu: MenuData | null): PageActionData[] {
    const items = menu?.groups.find((group) => group.key === "primary")?.items ?? [];

    return items.flatMap((item) => (item.action?.type === "page" ? [(item.action as PageMenuActionData).page] : []));
}
</script>

<template>
    <template v-for="(action, index) in leadingActions" :key="action.label">
        <PageActionButton
            :action="action"
            :is-primary="index === 0 && !hasPagePrimary"
            :data-reader-primary="index === 0 ? '' : undefined"
            data-page-action
        />
    </template>
    <slot />
    <template v-if="reader.contextMenu">
        <ItemMenuButton :mark="reader.contextMenu.mark" :subject="reader.title" :menu="reader.menu" round />
    </template>
</template>
