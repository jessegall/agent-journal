<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";
import { pageActionsOf } from "@shared/menuActions";

/**
 * The actions in a record's header: its one main action filled, up to two more, what the page adds in the slot, and
 * the menu that holds them all.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

const SHOWN_ACTION_COUNT = 3;

// ----------[ Computed ]----------

const shownActions = computed(() => shownActionsOf(props.reader));
const primaryAction = computed(() => leadingActionOf(props.reader.menu));
const secondaryActions = computed(() => shownActions.value.filter((action) => action !== primaryAction.value));

// ----------[ Methods ]----------

function shownActionsOf(reader: RecordReaderData): PageActionData[] {
    const all = pageActionsOf(reader.menu);

    if (!reader.contextMenu) return all;

    return all.filter((action) => !action.isDangerous).slice(0, SHOWN_ACTION_COUNT);
}

function leadingActionOf(menu: MenuData | null): PageActionData | undefined {
    const first = menu?.groups.find((group) => group.key === "primary")?.items[0]?.action;

    return first?.type === "page" ? (first as PageMenuActionData).page : undefined;
}
</script>

<template>
    <template v-if="primaryAction">
        <PageActionButton :action="primaryAction" is-primary data-reader-primary />
    </template>
    <template v-for="action in secondaryActions" :key="action.label">
        <PageActionButton :action="action" data-page-action />
    </template>
    <slot />
    <template v-if="reader.contextMenu">
        <ItemMenuButton :mark="reader.contextMenu" :subject="reader.title" :menu="reader.menu" />
    </template>
</template>
