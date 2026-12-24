<script setup lang="ts">
import { computed, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { keepStored, readStored } from "@shared/browserStorage";
import { translate } from "@shared/translate";
import type { PagePanelData } from "@generated/types/core";

/**
 * The button that opens the panel beside the chat on the panel you used last, or on the first one when you used none;
 * it shows only while no panel is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
}>();

const STORAGE_KEY = "chat-last-panel";

// ----------[ Computed ]----------

const isClosed = computed(() => props.panel.openKey === undefined && props.panel.tabs.length > 0);

const target = computed(() => {
    const lastKey = readStored("local", STORAGE_KEY);

    return props.panel.tabs.find((tab) => tab.key === lastKey) ?? props.panel.tabs[0];
});

// ----------[ Watchers ]----------

watch(
    () => props.panel.openKey,
    (key) => key !== undefined && keepStored("local", STORAGE_KEY, key),
    { immediate: true },
);
</script>

<template>
    <template v-if="isClosed">
        <IconButton
            icon="layout"
            size="lg"
            round
            :label="translate('chat.frontend.layout.chat_panel_button.open')"
            :href="target.href"
            data-chat-panel-button
        />
    </template>
</template>
