<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { AgentMessageEntryData, AgentMessageStateData } from "@generated/types/chat";
import ChatAvatar from "../display/ChatAvatar.vue";

/**
 * What agents write to each other, as one box: who wrote to whom, the newest message, the one before it in a line above,
 * and what one of them does now. The whole box opens the messages beside the chat, and is marked while they stand there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: AgentMessageEntryData;
    state?: AgentMessageStateData;
    compact?: boolean;
}>();

const page = usePage();

// ----------[ Computed ]----------

const isOpen = computed(() => {
    const { pathname, search } = new URL(props.entry.href, window.location.origin);

    return page.url === `${pathname}${search}`;
});
const box = computed(() => props.entry.box);
const recipients = computed(() => andMore(box.value.recipients.map((recipient) => recipient.name)));
const files = computed(() => andMore(box.value.fileNames));
const time = computed(() => clockTime(props.entry.at));

const count = computed(() => {
    if (props.compact || box.value.count < 2) return null;

    return translate("chat.frontend.list.agent_message.count", { count: box.value.count });
});

// ----------[ Methods ]----------

function andMore(names: string[]): string {
    if (names.length < 3) return names.join(", ");

    return translate("chat.frontend.list.agent_message.and_more", { name: names[0], count: names.length - 1 });
}
</script>

<template>
    <Link
        :href="entry.href"
        preserve-scroll
        preserve-state
        class="relative flex flex-col px-3 py-[9px] text-text-3 first:rounded-t-field last:rounded-b-field hover:bg-hover focus-visible:z-1 focus-visible:outline-2 focus-visible:outline-focus not-first:border-t not-first:border-line"
        :class="{ 'bg-sel': isOpen }"
        :aria-current="isOpen || undefined"
        data-agent-message-box
    >
        <span class="flex h-4.5 min-w-0 items-center gap-1.5 text-badge">
            <ChatAvatar :author="entry.author" />
            <span class="truncate font-medium text-text-2">{{ entry.author.name }}</span>
            <Icon name="arrow" :size="12" class="flex-none text-text-4" />
            <span class="sr-only">{{ translate("chat.frontend.list.agent_message.to") }}</span>
            <template v-if="box.recipients.length > 0"><ChatAvatar :author="box.recipients[0]" /></template>
            <span class="truncate">{{ recipients }}</span>
            <span class="ml-auto flex-none pl-2 text-meta tabular-nums">{{ time }}</span>
        </span>
        <template v-if="box.previous && !compact">
            <span class="mt-1.5 flex min-w-0 gap-1.5 border-l-2 border-line pl-2 text-small" data-agent-message-before>
                <span class="flex-none font-medium text-text-2">{{ box.previous.authorName }}</span>
                <span class="truncate">{{ box.previous.text }}</span>
            </span>
        </template>
        <template v-if="entry.text">
            <span
                class="mt-[5px] text-field [overflow-wrap:anywhere] text-text-2"
                :class="compact ? 'line-clamp-1' : 'line-clamp-2'"
                data-agent-message-text
            >
                {{ entry.text }}
            </span>
        </template>
        <template v-if="files">
            <span class="mt-1.5 flex min-w-0 items-center gap-1.5 text-badge">
                <Icon name="file" :size="12" class="flex-none" />
                <span class="truncate">{{ files }}</span>
            </span>
        </template>
        <template v-if="state || count">
            <span class="mt-[7px] flex items-center gap-1.5 text-badge" data-agent-message-foot>
                <template v-if="state">
                    <template v-if="state.isWorking">
                        <span class="size-1.5 flex-none rounded-full bg-current motion-safe:animate-pulse" />
                    </template>
                    <template v-else><Icon name="tick" :size="13" class="flex-none" /></template>
                    <span class="truncate">{{ state.label }}</span>
                </template>
                <template v-if="count">
                    <span class="flex-none" :class="{ 'ml-auto': state }">{{ count }}</span>
                </template>
            </span>
        </template>
    </Link>
</template>
