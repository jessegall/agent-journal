<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ChatReplyData } from "@generated/types/chat";
import WrittenText from "../display/WrittenText.vue";

/**
 * Whom a message of somebody else answers: a filled label for the viewer, so an answer to them stands out, and plain
 * words for anyone else. One the viewer has just reached is called new. The start of the answered message stands behind it. Pressing it goes to that message.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        message: ChatReplyData;
        isNew?: boolean;
    }>(),
    {
        isNew: false,
    },
);

// ----------[ Computed ]----------

const label = computed(() => {
    if (!props.message.isByViewer) {
        return translate("chat.frontend.conversation.answer.to", { name: props.message.authorName });
    }

    return props.isNew
        ? translate("chat.frontend.conversation.answer.new")
        : translate("chat.frontend.conversation.answer.to_you");
});

const quote = computed(() => props.message.text || translate("chat.frontend.conversation.answer.picture"));
</script>

<template>
    <a
        :href="`#message-${message.id}`"
        class="flex min-w-0 max-w-full items-center self-start text-small text-text-3 hover:text-text-2"
        :class="message.isByViewer ? 'mb-1 gap-2' : 'mb-0.5 gap-1.5'"
        data-chat-reply-to
    >
        <span
            class="flex flex-none items-center gap-[5px] font-medium"
            :class="
                message.isByViewer ? 'h-5 rounded-full bg-brand pr-2 pl-1.5 text-badge text-on-brand' : 'text-text-2'
            "
            :data-to-viewer="message.isByViewer || undefined"
        >
            <Icon name="reply" :size="12" :class="{ 'text-text-3': !message.isByViewer }" />
            {{ label }}
        </span>
        <WrittenText class="truncate leading-5" :text="quote" />
    </a>
</template>
