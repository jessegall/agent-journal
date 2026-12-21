<script setup lang="ts">
import { computed, ref } from "vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import QuietLine from "@components/list/QuietLine.vue";
import { translate } from "@shared/translate";
import type { ChatEntryData } from "@generated/types/chat";
import ChatMarkLine from "./ChatMarkLine.vue";

/**
 * The steps between two messages, or lines of one sort after each other, folded into one quiet line with their count and
 * the newest; opening it lists each mark, and a mark opens its own dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    marks: ChatEntryData[];
}>();

const emit = defineEmits<{
    open: [mark: ChatEntryData];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const count = computed(() => {
    const total = props.marks.length;

    return (
        props.marks[0].groupLine?.replace(":count", String(total)) ??
        translate("chat.frontend.list.mark_group.steps", { count: total })
    );
});

const newestText = computed(() => {
    const newest = props.marks[props.marks.length - 1];
    const words = newest.groupLine === null ? [newest.text] : [];

    return [...words, ...newest.details.slice(0, 1).map(({ value }) => value)].join(" · ");
});
</script>

<template>
    <div class="flex flex-col self-start" data-chat-mark-group>
        <QuietLine
            :icon="isOpen ? 'chevron-down' : 'chevron'"
            :text="count"
            :aria-expanded="isOpen"
            data-chat-mark-group-toggle
            @click="isOpen = !isOpen"
        >
            <span class="max-w-90 min-w-0 truncate text-text-4" data-chat-mark-group-newest>
                {{ newestText }}
            </span>
        </QuietLine>
        <FoldRegion :is-open="isOpen">
            <div class="mt-2 ml-1.5 flex flex-col gap-1.5 border-l border-line pl-3.5" data-chat-mark-group-items>
                <template v-for="mark in marks" :key="mark.id">
                    <ChatMarkLine :mark="mark" @open="emit('open', mark)" />
                </template>
            </div>
        </FoldRegion>
    </div>
</template>
