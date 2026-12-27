<script setup lang="ts">
import ScrollPane from "@components/layout/ScrollPane.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import type { ChildCardData } from "@/generated/types/core";
import { pageComponent } from "@layouts/pageComponents";
import { providePanelListPlace } from "@shared/panelListPlace";
import { cardValueName, useCardContent } from "@shared/useCardContent";
import { useKeptContent } from "@shared/useKeptContent";

/**
 * What a floating card holds, drawn by the component the card names and read while it is open, wherever the card opens.
 * Its content stays while it is read again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ChildCardData;
    content?: Record<string, unknown>;
    isOpen: boolean;
}>();

// ----------[ Composables ]----------

const { hasFailed, read } = useCardContent(
    props.card.key,
    () => props.isOpen,
    () => props.card.href,
);

const { shown, isRefreshing } = useKeptContent(
    props.card.key,
    () => props.content,
    () => props.isOpen,
);

// ----------[ Lifecycle ]----------

providePanelListPlace(() => ({
    name: props.card.key,
    address: props.card.href,
    valueName: (value) => cardValueName(props.card.key, value),
}));
</script>

<template>
    <PanelPage :is-loading="shown === null" :is-refreshing="isRefreshing" :has-failed="hasFailed" @try-again="read">
        <ScrollPane>
            <component :is="pageComponent(card.component)" v-bind="shown" />
        </ScrollPane>
    </PanelPage>
</template>
