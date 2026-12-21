<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { messageTime, runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { useShownPaths } from "@shared/shownPath";
import type { SubagentActivityData } from "@generated/types/chat";
import ChatTerminalLine from "../display/ChatTerminalLine.vue";

/**
 * One thing a subagent did, on one line with how long it took or how it went wrong, and when; a command opens to what it
 * printed, and several files to their names.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: SubagentActivityData;
}>();

const LEAST_SHOWN_MILLISECONDS = 1000;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const now = useNow();
const { shown } = useShownPaths();

// ----------[ Computed ]----------

const canOpen = computed(() => props.line.command !== null || props.line.names.length > 0);

const time = computed(() => messageTime(props.line.startedAt, now.value));

const length = computed(() => {
    if (props.line.finishedAt === null) return null;

    const milliseconds = Date.parse(props.line.finishedAt) - Date.parse(props.line.startedAt);

    return milliseconds < LEAST_SHOWN_MILLISECONDS ? null : runTime(milliseconds);
});
</script>

<template>
    <li class="border-b border-line" data-subagent-activity-line>
        <component
            :is="canOpen ? BaseButton : 'div'"
            class="flex min-h-9 w-full items-center gap-2.25 pr-6 pl-4 text-left text-field pointer-coarse:min-h-11"
            :class="
                canOpen
                    ? 'hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus'
                    : ''
            "
            :aria-expanded="canOpen ? isOpen : undefined"
            @click="canOpen && (isOpen = !isOpen)"
        >
            <span class="grid w-3 flex-none text-text-3">
                <template v-if="canOpen">
                    <Icon
                        name="chevron"
                        :size="12"
                        class="transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                        :class="{ 'rotate-90': isOpen }"
                    />
                </template>
            </span>
            <Icon :name="line.icon" :size="14" class="flex-none text-text-3" />
            <span
                class="min-w-0 flex-1 truncate"
                :class="line.isRawCommand ? 'font-mono text-small text-text-2' : 'text-text'"
                v-text="shown(line.words)"
            />
            <template v-if="line.failure ?? length">
                <span
                    class="flex-none text-small tabular-nums"
                    :class="line.failure ? 'text-danger' : 'text-text-3'"
                    data-subagent-activity-end
                >
                    {{ line.failure ?? length }}
                </span>
            </template>
            <span class="flex-none text-small text-text-3 tabular-nums">{{ time }}</span>
        </component>
        <template v-if="isOpen && line.command">
            <ol class="bg-term py-2 pl-3 font-mono text-[12px] leading-[1.65] text-term-text">
                <ChatTerminalLine :line="line.command" is-open @turn="isOpen = false" />
            </ol>
        </template>
        <template v-else-if="isOpen">
            <ul class="grid gap-0.75 pr-6 pb-2 pl-14 text-small text-text-2" data-subagent-activity-names>
                <template v-for="name in line.names" :key="name">
                    <li class="[overflow-wrap:anywhere]">{{ shown(name) }}</li>
                </template>
            </ul>
        </template>
    </li>
</template>
