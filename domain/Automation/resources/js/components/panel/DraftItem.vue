<script setup lang="ts">
import type { AutomationListItemData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import PanelItem from "../display/PanelItem.vue";

/**
 * A draft on one line of the panel of a chat: its name, what is known of it and how much is left.
 */

// ----------[ Setup ]----------

defineProps<{
    item: AutomationListItemData;
}>();
</script>

<template>
    <li>
        <PanelItem :name="item.label" :data-chat-draft="item.key">
            <template v-if="item.when || item.what">
                <span class="truncate">{{ [item.when, item.what].filter(Boolean).join(" → ") }}</span>
            </template>
            <template #end>
                <span
                    class="text-small whitespace-nowrap"
                    :class="item.iconStatusLabel ? 'text-tone-warn' : 'text-text-3'"
                >
                    {{ item.iconStatusLabel ?? translate("automation.frontend.draft.label") }}
                </span>
            </template>
        </PanelItem>
    </li>
</template>
