<script setup lang="ts">
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Spinner from "@components/feedback/Spinner.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { TerminalProgramData } from "@generated/types/core";

/**
 * The command that starts a chat in a terminal on your machine: the program to run it with, where to run it, and that
 * the page waits for it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    terminals: readonly TerminalProgramData[];
    command: string;
    line: string;
}>();

const program = defineModel<string>("program", { required: true });

// ----------[ Methods ]----------

function markOf(key: string): TerminalProgramData["mark"] | null {
    return props.terminals.find((one) => one.key === key)?.mark ?? null;
}
</script>

<template>
    <div class="flex flex-col items-start gap-3">
        <SegmentedControl
            v-model="program"
            class="max-[760px]:self-stretch"
            fills
            :label="translate('chat.frontend.new_chat.program')"
            :items="terminals.map((one) => ({ value: one.key, label: one.label }))"
        >
            <template #icon="{ value }"><DriverIcon :mark="markOf(value)" :size="14" /></template>
        </SegmentedControl>
        <p class="px-1 text-small text-text-2">{{ line }}</p>
        <div class="self-stretch">
            <TerminalCommand :command="command" />
        </div>
        <p class="flex items-center gap-1.5 px-1 text-small text-text-3" role="status">
            <Spinner />
            {{ translate("chat.frontend.new_chat.waiting") }}
        </p>
    </div>
</template>
