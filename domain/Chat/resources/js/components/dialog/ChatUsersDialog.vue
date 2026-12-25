<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { ChatUsersData } from "@generated/types/chat";
import ChatAccessLines from "./ChatAccessLines.vue";

/**
 * Who a chat is shared with: each other user with the choice of what they may do in it, and below them what its agents
 * work with there.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: ChatUsersData;
}>();
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-chat-users>
        <template v-if="content">
            <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
            <div class="flex flex-col gap-1 px-4 py-4">
                <template v-for="user in content.users" :key="user.title">
                    <ReaderSettingSelect :setting="user" data-chat-user />
                </template>
            </div>
            <template v-if="content.accesses.length > 0">
                <ChatAccessLines :accesses="content.accesses" />
            </template>
        </template>
    </OpenedDialog>
</template>
