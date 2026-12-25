<script setup lang="ts">
import type { AddressedChatData } from "@generated/types/journallinks";

/**
 * The chats and invites a change of the address does the same to, under what that is.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    chats: AddressedChatData[];
    isEnding?: boolean;
}>();
</script>

<template>
    <section>
        <h3 class="mt-3.5 mb-0.5 text-small" :class="isEnding ? 'font-medium text-danger-text' : 'text-text-3'">
            {{ title }}
        </h3>
        <ul>
            <template v-for="(chat, place) in chats" :key="place">
                <li
                    class="flex min-h-8.5 items-center gap-2.5 border-b border-line py-1 text-body pointer-coarse:min-h-11"
                >
                    <span class="min-w-0 flex-1 text-text">{{ chat.name }}</span>
                    <template v-if="chat.journal">
                        <span class="text-field text-text-3">{{ chat.journal }}</span>
                    </template>
                </li>
            </template>
        </ul>
    </section>
</template>
