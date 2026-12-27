<script setup lang="ts">
import { computed } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import type { ChatChoiceGroupData } from "@generated/types/chat";
import ChatSwitcherItem from "./ChatSwitcherItem.vue";

/**
 * A group in the list of chats, such as those that need you: its label and its chats. While you search only the chats.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    group: ChatChoiceGroupData;
    listId: string;
    currentKey: string;
    words: string;
}>();

defineEmits<{
    choose: [];
}>();

// ----------[ Computed ]----------

const isSearching = computed(() => props.words !== "");
</script>

<template>
    <template v-if="!isSearching">
        <GroupLabel place="menu">{{ group.label }}</GroupLabel>
    </template>
    <template v-for="chat in group.items" :key="chat.key">
        <ChatSwitcherItem
            :id="`${listId}-${chat.key}`"
            :chat="chat"
            :is-current="chat.key === currentKey"
            :words="words"
            @click="$emit('choose')"
        />
    </template>
</template>
