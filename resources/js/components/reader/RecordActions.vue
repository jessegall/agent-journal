<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useAskForPart } from "@components/reader/readerPart";
import type { MenuData, PageActionData, PageMenuActionData, RecordReaderData } from "@/generated/types/core";

/**
 * The actions in a record's header: the record's leading actions as buttons, the main one first, and what the page adds
 * in the slot, which may be the main one. The action whose part the reader holds itself leads there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    hasPagePrimary?: boolean;
}>();

// ----------[ Composables ]----------

const askForPart = useAskForPart();

// ----------[ Computed ]----------

const partKey = computed(() => (props.reader.textPart ?? props.reader.sectionPart)?.actionKey);
const allActions = computed(() => leadingActionsOf(props.reader.menu));
const partAction = computed(() => allActions.value.find(opensPart));
const leadingActions = computed(() => allActions.value.filter((action) => !opensPart(action)));

// ----------[ Methods ]----------

function opensPart(action: PageActionData): boolean {
    return partKey.value !== undefined && action.key === partKey.value;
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
        <SecondaryButton size="small" data-reader-part-action @click="askForPart({ isWriting: true })">
            {{ partAction.label }}
        </SecondaryButton>
    </template>
    <slot />
</template>
