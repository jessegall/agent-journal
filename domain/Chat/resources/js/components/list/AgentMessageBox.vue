<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { AgentMessageEntryData, AgentMessageStateData } from "@generated/types/chat";
import AgentMessageFoot from "./AgentMessageFoot.vue";
import TalkHead from "../talk/TalkHead.vue";
import QuoteCardButton from "../conversation/QuoteCardButton.vue";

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

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const isOpen = computed(() => page.url === props.entry.href);
const box = computed(() => props.entry.box);
const writer = computed(() => ({ name: props.entry.author.name, author: props.entry.author }));

const recipients = computed(() => ({
    name: andMore(box.value.recipients.map((recipient) => recipient.name)),
    author: box.value.recipients[0],
}));

const files = computed(() => andMore(box.value.fileNames));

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
    <div class="group/box relative first:rounded-t-field last:rounded-b-field not-first:border-t not-first:border-line">
        <Link
            :href="entry.href"
            preserve-scroll
            preserve-state
            class="flex flex-col rounded-[inherit] px-3 py-[9px] text-text-3 hover:bg-hover focus-visible:z-1 focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:pr-12"
            :class="{ 'bg-sel': isOpen }"
            :aria-current="isOpen || undefined"
            data-agent-message-box
        >
            <TalkHead :from="writer" :to="recipients" :at="entry.at" is-small />
            <template v-if="box.previous && !compact">
                <span
                    class="mt-1.5 flex min-w-0 gap-1.5 border-l-2 border-line pl-2 text-small"
                    data-agent-message-before
                >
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
                <AgentMessageFoot :state="state" :count="count" />
            </template>
        </Link>
        <span
            class="absolute right-1.5 bottom-1.5 rounded-control bg-bg-2 opacity-0 transition-opacity duration-(--duration-hover) group-focus-within/box:opacity-100 group-hover/box:opacity-100 pointer-coarse:opacity-100"
        >
            <QuoteCardButton :quote="entry.quote" :subject="entry.author.name" />
        </span>
    </div>
</template>
