<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import { messageTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { translate } from "@shared/translate";
import type { SubagentLogLineData } from "@generated/types/chat";

/**
 * One line a subagent wrote about its work, with when, the record it is about and whether it is important.
 */

// ----------[ Setup ]----------

defineProps<{
    line: SubagentLogLineData;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <li class="text-body" data-subagent-log-line>
        <p class="flex flex-wrap items-center gap-x-1.5 text-small text-text-3">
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
            <template v-if="line.isImportant">
                <span class="flex items-center gap-1 text-tone-warn">
                    <Icon name="flag" :size="12" />
                    {{ translate("chat.frontend.list.subagent_log_line.important") }}
                </span>
            </template>
        </p>
        <p class="whitespace-pre-wrap text-text [overflow-wrap:anywhere]" v-text="line.text" />
    </li>
</template>
