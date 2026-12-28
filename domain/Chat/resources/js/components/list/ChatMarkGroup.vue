<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import QuietLine from "@components/list/QuietLine.vue";
import { translate } from "@shared/translate";
import type { ChatMarkEntryData } from "@generated/types/chat";
import ChatMarkLine from "./ChatMarkLine.vue";

/**
 * The steps between two messages, or lines of one sort after each other, folded into one quiet line with their
 * count; opening it lists each mark, and a mark opens its own dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    marks: ChatMarkEntryData[];
}>();

const emit = defineEmits<{
    open: [mark: ChatMarkEntryData];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const wasOpened = ref(false);

// ----------[ Computed ]----------

const count = computed(() => {
    const total = props.marks.length;

    return (
        props.marks[0].groupLine?.replace(":count", String(total)) ??
        translate("chat.frontend.list.mark_group.steps", { count: total })
    );
});

const search = computed(() => props.marks[0].search);
const words = computed(() => props.marks.map((mark) => mark.search?.words).join(", "));

const searchCount = computed(() => {
    const found = props.marks.flatMap((mark) => mark.search ?? []).filter((one) => one.count > 0);
    const total = found.reduce((sum, one) => sum + one.count, 0);
    const isOfMessages = found.length > 0 && found.every((one) => one.isOfMessages);
    const words = isOfMessages ? "chat.frontend.search.messages" : "chat.frontend.search.results";

    return translate("chat.frontend.search.group", {
        searches: props.marks.length,
        results: translate(words, { count: total }),
    });
});

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
    wasOpened.value = true;
}
</script>

<template>
    <div class="flex min-w-0 flex-col self-start" :class="{ 'w-full max-w-140': search }" data-chat-mark-group>
        <template v-if="search">
            <BaseButton
                class="flex min-h-6 w-full min-w-0 items-center gap-1.75 rounded-sm text-left text-badge text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
                :aria-expanded="isOpen"
                data-chat-mark-group-toggle
                @click="toggle"
            >
                <Icon name="search" :size="14" class="shrink-0" />
                <span class="max-w-24 shrink-0 truncate">{{ marks[0].author.name }}</span>
                <span :title="words" class="min-w-0 truncate text-text-2">{{ words }}</span>
                <span class="ml-auto shrink-0">{{ searchCount }}</span>
                <Icon :name="isOpen ? 'chevron-down' : 'chevron'" :size="12" />
            </BaseButton>
        </template>
        <template v-else>
            <QuietLine
                :icon="isOpen ? 'chevron-down' : 'chevron'"
                :text="count"
                :aria-expanded="isOpen"
                data-chat-mark-group-toggle
                @click="toggle"
            />
        </template>
        <FoldRegion :is-open="isOpen">
            <div
                class="mt-2 ml-1.5 flex min-w-0 flex-col gap-1.5 border-l border-line pl-3.5"
                data-chat-mark-group-items
            >
                <template v-if="wasOpened">
                    <template v-for="mark in marks" :key="mark.id">
                        <ChatMarkLine :mark="mark" @open="emit('open', mark)" />
                    </template>
                </template>
            </div>
        </FoldRegion>
    </div>
</template>
