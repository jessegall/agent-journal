<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { PageActionData } from "@generated/types/core";

/**
 * The one line under the field of a new chat: what stands in the way of sending, with the way out beside it, or the
 * command that starts it below it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    action?: string;
    command?: string;
    retry?: PageActionData | null;
    isRefusal?: boolean;
}>();

const emit = defineEmits<{
    act: [];
}>();
</script>

<template>
    <div class="flex flex-col gap-2">
        <div
            class="flex items-center gap-3 px-1 text-field"
            :class="isRefusal ? 'text-danger' : 'text-text-2'"
            :role="isRefusal ? 'alert' : 'status'"
            data-new-chat-line
        >
            <span>{{ text }}</span>
            <template v-if="retry">
                <PageActionButton :action="retry" />
            </template>
            <template v-if="action">
                <SecondaryButton size="small" @click="emit('act')">{{ action }}</SecondaryButton>
            </template>
        </div>
        <template v-if="command">
            <TerminalCommand :command="command" />
        </template>
    </div>
</template>
