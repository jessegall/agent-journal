<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatEntryData } from "@generated/types/chat";
import ChatMarkLine from "./ChatMarkLine.vue";

/**
 * Marks of one kind that follow each other, folded into one quiet line with their count; opening it lists each mark,
 * and a mark opens its own dialog.
 */
const props = defineProps<{ marks: ChatEntryData[] }>();
const emit = defineEmits<{ open: [mark: ChatEntryData] }>();

const isOpen = ref(false);
const first = props.marks[0];
</script>

<template>
    <div class="flex flex-col gap-1.5 self-start" data-chat-mark-group>
        <Button
            variant="bare"
            class="inline-flex w-fit items-center gap-1.75 rounded-sm text-left text-badge text-text-3 hover:text-text-2 focus-visible:outline-2 focus-visible:outline-focus"
            :aria-expanded="isOpen"
            data-chat-mark-group-toggle
            @click="isOpen = !isOpen"
        >
            <template v-if="first.icon !== null">
                <Icon :name="first.icon" :size="14" class="shrink-0" />
            </template>
            <span class="min-w-0">{{ first.text }}</span>
            <span class="rounded-full bg-hover px-1.5 text-[10px] leading-4 tabular-nums" data-chat-mark-group-count>{{
                marks.length
            }}</span>
            <Icon name="chevron" :size="12" class="shrink-0 transition-transform" :class="isOpen ? 'rotate-90' : ''" />
        </Button>
        <template v-if="isOpen">
            <div class="ml-1.75 flex flex-col gap-1.5 border-l border-line pl-3" data-chat-mark-group-items>
                <template v-for="mark in marks" :key="mark.id">
                    <ChatMarkLine :mark="mark" @open="emit('open', mark)" />
                </template>
            </div>
        </template>
    </div>
</template>
