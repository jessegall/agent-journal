<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { ChatMessageEntryData } from "@generated/types/chat";

/**
 * What was made of a message, such as a task: small links below it, each opening the record beside the chat.
 */

// ----------[ Setup ]----------

defineProps<{
    records: ChatMessageEntryData["records"];
}>();

const ICON_SIZE = 13;
</script>

<template>
    <span class="flex max-w-full flex-col gap-0.5" data-chat-records>
        <template v-for="record in records" :key="record.href">
            <Link
                :href="record.href"
                preserve-scroll
                preserve-state
                class="flex min-w-0 items-center gap-1.5 text-small text-text-3 hover:text-text"
                data-chat-record
            >
                <Icon :name="record.icon" :size="ICON_SIZE" class="flex-none" />
                <span class="flex-none font-medium">{{ record.label }}</span>
                <span class="truncate">{{ record.title }}</span>
            </Link>
        </template>
    </span>
</template>
