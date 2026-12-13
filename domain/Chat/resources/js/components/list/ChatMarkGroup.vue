<script setup lang="ts">
import { ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import QuietLine from "@components/list/QuietLine.vue";
import type { ChatEntryData } from "@generated/types/chat";
import ChatMarkLine from "./ChatMarkLine.vue";

/**
 * Marks of one kind that follow each other, folded into one quiet line with their count; opening it lists each mark,
 * and a mark opens its own dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    marks: ChatEntryData[];
}>();

const emit = defineEmits<{
    open: [mark: ChatEntryData];
}>();

const FIRST = props.marks[0];

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <div class="flex flex-col gap-1.5 self-start" data-chat-mark-group>
        <QuietLine
            :icon="FIRST.icon"
            :text="FIRST.text"
            :aria-expanded="isOpen"
            data-chat-mark-group-toggle
            @click="isOpen = !isOpen"
        >
            <span class="rounded-full bg-hover px-1.5 text-[10px] leading-4 tabular-nums" data-chat-mark-group-count>
                {{ marks.length }}
            </span>
            <Icon name="chevron" :size="12" class="shrink-0 transition-transform" :class="isOpen ? 'rotate-90' : ''" />
        </QuietLine>
        <template v-if="isOpen">
            <div class="ml-1.75 flex flex-col gap-1.5 border-l border-line pl-3" data-chat-mark-group-items>
                <template v-for="mark in marks" :key="mark.id">
                    <ChatMarkLine :mark="mark" @open="emit('open', mark)" />
                </template>
            </div>
        </template>
    </div>
</template>
