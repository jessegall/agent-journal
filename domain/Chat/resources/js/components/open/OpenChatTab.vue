<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import { translate } from "@shared/translate";
import type { OpenChatData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * A minimised chat at the bottom of the screen: its agent, its name and a dot while the agent works. A message the viewer
 * has not read shows how it starts and how many there are; it never opens the chat by itself.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chat: OpenChatData | null;
}>();

const emit = defineEmits<{
    open: [];
    close: [];
}>();

// ----------[ Computed ]----------

const agent = computed(() => props.chat?.agent);
const hasNews = computed(() => Boolean(props.chat?.count));
const isWorking = computed(() => !hasNews.value && agent.value?.status === "working");
</script>

<template>
    <div
        class="flex min-h-9.5 w-59 items-center gap-2 rounded-t-field border border-b-0 pr-1.5 text-small text-text-3 shadow-(--shadow-window) max-[760px]:min-h-13 max-[760px]:w-auto max-[760px]:min-w-0 max-[760px]:flex-1 max-[760px]:rounded-composer max-[760px]:border-b max-[760px]:pr-1"
        :class="hasNews ? 'border-border-3 bg-raised' : 'border-border-2 bg-bg-2'"
        data-open-chat-tab
    >
        <BaseButton
            class="flex min-w-0 flex-1 items-center gap-2 self-stretch rounded-control pl-3 text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :class="hasNews ? 'py-2' : 'py-1.5'"
            @click="emit('open')"
        >
            <template v-if="agent"><DriverMark :mark="agent.mark" :size="12" :state="agent.status" /></template>
            <span class="min-w-0 flex-1">
                <span class="block truncate" :class="hasNews ? 'font-semibold text-text' : 'font-medium text-text-2'">
                    <NamingName :is-naming="Boolean(chat?.isNaming)" :name="chat?.label" />
                </span>
                <template v-if="hasNews && chat?.newWords">
                    <span class="block truncate text-text-2" data-new-words v-text="chat.newWords" />
                </template>
            </span>
            <template v-if="isWorking">
                <span class="size-1.5 shrink-0 rounded-full bg-tone-work" aria-hidden="true" data-working />
            </template>
            <UnreadBadge :count="chat?.count ?? 0" />
        </BaseButton>
        <IconButton
            icon="close"
            :label="translate('core.frontend.words.close')"
            class="max-[760px]:size-11"
            data-close-chat
            @click="emit('close')"
        />
    </div>
</template>
