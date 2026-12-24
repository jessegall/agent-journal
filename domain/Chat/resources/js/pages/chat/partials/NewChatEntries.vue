<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { NewChatEntryData } from "@generated/types/chat";
import { useDialog } from "@shared/useDialog";

/**
 * Other ways to start a chat, under the message box: each opens its own dialog.
 */

// ----------[ Setup ]----------

defineProps<{
    entries: readonly NewChatEntryData[];
}>();

// ----------[ Composables ]----------

const { open } = useDialog();
</script>

<template>
    <div class="flex flex-wrap items-center gap-1 px-1" data-new-chat-entries>
        <template v-for="entry in entries" :key="entry.label">
            <GhostButton size="small" @click="open(entry.dialog, { title: entry.label })">
                <Icon :name="entry.icon" :size="14" />
                {{ entry.label }}
            </GhostButton>
        </template>
    </div>
</template>
