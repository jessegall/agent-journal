<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { DocumentFeedbackSectionData } from "@generated/types/documents";
import { openFeedback } from "./annotations";

/**
 * Ask for feedback on the whole document: a menu of the agents the reader may see, read when the menu opens; choosing
 * one sends that agent a chat message asking for feedback on it.
 */
defineProps<{ choices?: DocumentFeedbackSectionData }>();

function request(address: string, agentId: string): void {
    router.post(address, { agent: agentId }, { preserveScroll: true });
}
</script>

<template>
    <Menu
        label="Ask for feedback"
        align="left"
        keeps-open-without-items
        trigger-class="h-6 gap-1.5 rounded-button border border-border-2 px-2 text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
        @opened="openFeedback"
    >
        <template #trigger><Icon name="speech" :size="14" />Ask for feedback</template>
        <template v-if="choices !== undefined">
            <template v-for="recipient in choices.recipients" :key="recipient.id">
                <MenuItem @click="request(choices.address, recipient.id)">{{ recipient.name }}</MenuItem>
            </template>
        </template>
    </Menu>
</template>
