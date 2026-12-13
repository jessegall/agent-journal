<script setup lang="ts">
import { duration } from "@shared/format";
import type { ChatShellSegmentData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The segments of a shell call, each with how long it ran, a running mark while it runs and its exit code when it
 * failed.
 */

// ----------[ Setup ]----------

defineProps<{
    segments: ChatShellSegmentData[];
}>();

// ----------[ Methods ]----------

function timeOf(segment: ChatShellSegmentData): string {
    const ran = segment.milliseconds === null ? "" : duration(segment.milliseconds);
    const time = segment.isRunning ? "running" : ran;
    const failed = segment.exitCode !== null && segment.exitCode !== 0;

    return failed ? translate("chat.frontend.list.shell_segments.exit", { time, exit_code: segment.exitCode }) : time;
}
</script>

<template>
    <ol class="flex flex-col gap-1" data-chat-shell-segments>
        <template v-for="(segment, index) in segments" :key="index">
            <li
                class="flex items-baseline justify-between gap-3 font-mono text-small text-text-2"
                data-chat-shell-segment
            >
                <span class="min-w-0 wrap-anywhere">{{ segment.text }}</span>
                <span class="shrink-0 text-text-3">{{ timeOf(segment) }}</span>
            </li>
        </template>
    </ol>
</template>
