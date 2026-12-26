<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import LogLineBody from "@components/list/LogLineBody.vue";
import { messageTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { translate } from "@shared/translate";
import type { StartedAgentLogLineData } from "@generated/types/chat";

/**
 * One line a child wrote about its work, with when, the record it is about and whether it is important.
 */

// ----------[ Setup ]----------

defineProps<{
    line: StartedAgentLogLineData;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <li class="text-body" data-started-agent-log-line>
        <LogLineBody
            :text="line.text"
            :important="line.isImportant"
            :important-label="translate('chat.frontend.list.started_agent_log_line.important')"
        >
            <span class="tabular-nums">{{ messageTime(line.writtenAt, now) }}</span>
            <component
                :is="line.href ? Link : 'span'"
                :href="line.href ?? undefined"
                preserve-state
                :class="{
                    'hover:text-text hover:underline focus-visible:outline-2 focus-visible:outline-focus': line.href,
                }"
            >
                {{ line.recordLabel }}
            </component>
        </LogLineBody>
    </li>
</template>
