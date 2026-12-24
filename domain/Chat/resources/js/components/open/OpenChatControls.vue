<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import { show as chatPage } from "@generated/routes/chats";
import type { OpenChatData } from "@generated/types/chat";

/**
 * What the bar of an open chat offers: the menu of the chat, Minimise, its own page and Close.
 */

// ----------[ Setup ]----------

defineProps<{
    chat: OpenChatData | null;
}>();

const emit = defineEmits<{
    minimise: [];
    close: [];
}>();
</script>

<template>
    <div class="flex items-center gap-0.5 [&_button,&_a]:max-[760px]:size-11">
        <template v-if="chat">
            <template v-if="chat.contextMenu">
                <ItemMenuButton :mark="chat.contextMenu.mark" :subject="chat.label" square />
            </template>
        </template>
        <IconButton
            icon="minimize"
            :label="translate('chat.frontend.open_chat.minimise')"
            data-minimise-chat
            @click="emit('minimise')"
        />
        <template v-if="chat">
            <IconButton
                icon="wide"
                :label="translate('chat.frontend.open_chat.full_page')"
                :href="chatPage(chat.key).url"
                data-open-full-page
            />
        </template>
        <IconButton
            icon="close"
            :label="translate('chat.frontend.open_chat.close')"
            data-close-chat
            @click="emit('close')"
        />
    </div>
</template>
