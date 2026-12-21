<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useAskForList } from "@components/reader/readerPart";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";

/**
 * The actions in a record's header: the record's leading actions as buttons, the main one first, and what the page adds
 * in the slot, which may be the main one. The action whose list the reader holds itself opens that list.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    hasPagePrimary?: boolean;
}>();

// ----------[ Composables ]----------

const askForList = useAskForList();

// ----------[ Computed ]----------

const allActions = computed(() => leadingActionsOf(props.reader.menu));
const partAction = computed(() => allActions.value.find(opensPart));
const leadingActions = computed(() => allActions.value.filter((action) => !opensPart(action)));

// ----------[ Methods ]----------

function opensPart(action: PageActionData): boolean {
    return props.reader.textPart !== undefined && action.key === props.reader.textPart.actionKey;
}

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
    <template v-if="partAction">
        <SecondaryButton size="small" data-reader-part-action @click="askForList">
            {{ partAction.label }}
        </SecondaryButton>
    </template>
    <slot />
</template>
