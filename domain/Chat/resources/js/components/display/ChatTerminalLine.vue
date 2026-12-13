<script setup lang="ts">
import Button from "@components/button/Button.vue";
import type { ChatTerminalLineData } from "@generated/types/chat";

/**
 * One command in the terminal beside a chat, opening to the whole command with what it printed.
 */
defineProps<{ line: ChatTerminalLineData; isOpen: boolean }>();
const emit = defineEmits<{ turn: [] }>();
</script>

<template>
    <li :class="line.refusal === null ? '' : 'text-term-error'" :data-chat-terminal-line="line.prompt">
        <Button
            variant="bare"
            class="flex w-full min-w-0 items-baseline gap-2 px-3 text-left font-[inherit] hover:bg-white/5"
            :aria-expanded="isOpen"
            @click="emit('turn')"
        >
            <span class="shrink-0 text-term-dim select-none">{{ line.prompt }}</span>
            <span
                class="min-w-0 flex-1"
                :class="isOpen ? 'break-words whitespace-pre-wrap' : 'truncate'"
                data-chat-terminal-text
                >{{ line.text }}</span
            >
            <template v-if="line.refusal !== null">
                <span class="shrink-0" data-chat-terminal-refused>refused</span>
            </template>
        </Button>
        <template v-if="isOpen && (line.refusal ?? line.output) !== null">
            <pre class="px-3 pb-1 pl-7 break-words whitespace-pre-wrap text-term-out" data-chat-terminal-output>{{
                line.refusal ?? line.output
            }}</pre>
        </template>
    </li>
</template>
