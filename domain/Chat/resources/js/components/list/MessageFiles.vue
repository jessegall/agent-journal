<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatEntryData } from "@generated/types/chat";
import { sentPictureOf } from "../../sentImages";

/**
 * The files of a message.
 */

// ----------[ Setup ]----------

defineProps<{
    message: ChatEntryData;
}>();
</script>

<template>
    <ul class="mb-1 flex flex-wrap gap-1.5" data-chat-attachments>
        <template v-for="attachment in message.attachments" :key="attachment.id">
            <li class="inline-flex items-center gap-0.5">
                <template v-if="attachment.isImage">
                    <a :href="attachment.href" target="_blank" class="block" data-chat-attachment-image>
                        <img
                            :src="sentPictureOf(attachment.id) ?? attachment.href"
                            :alt="attachment.name"
                            class="block max-h-60 max-w-full rounded-field border border-line object-contain"
                        />
                    </a>
                </template>
                <template v-else>
                    <a
                        :href="attachment.href"
                        download
                        class="inline-flex items-center gap-1.5 rounded-field border border-line px-2 py-1 text-small text-text-2 hover:bg-hover"
                        data-chat-attachment
                    >
                        <Icon name="attach" :size="12" />
                        <span class="max-w-[28ch] truncate">{{ attachment.name }}</span>
                        <span class="text-text-3">{{ attachment.size }}</span>
                    </a>
                </template>
                <ItemMenuButton :mark="attachment.contextMenu!.mark" :subject="attachment.name" />
            </li>
        </template>
    </ul>
</template>
