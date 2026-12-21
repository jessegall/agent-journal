<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { ChatPeopleData } from "@generated/types/chat";

/**
 * Who a chat is shared with: each other user with the choice of what they may do in it.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: ChatPeopleData;
}>();
</script>

<template>
    <OpenedDialog body-height="short" :title="content?.title" :close-label="content?.closeLabel" data-chat-people>
        <template v-if="content">
            <p class="m-0 px-4 pt-4 text-small text-text-2">{{ content.line }}</p>
            <div class="flex flex-col gap-1 px-4 py-4">
                <template v-for="person in content.people" :key="person.title">
                    <ReaderSettingSelect :setting="person" data-chat-person />
                </template>
            </div>
        </template>
    </OpenedDialog>
</template>
