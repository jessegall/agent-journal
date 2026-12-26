<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import DisclosureItem from "@components/list/DisclosureItem.vue";
import { messageTime, runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { useShownPaths } from "@shared/shownPath";
import type { StartedAgentActivityData } from "@generated/types/chat";
import StartedAgentCallDetail from "./StartedAgentCallDetail.vue";

/**
 * One step of a child, on one line with how long it took or how it went wrong, and when; several files open to
 * their names, and a command or any other tool to what it was given and answered, read again once it has finished.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: StartedAgentActivityData;
}>();

const LEAST_SHOWN_MILLISECONDS = 1000;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const now = useNow();
const { shown } = useShownPaths();

// ----------[ Computed ]----------

const canOpen = computed(() => props.line.opensToCall || props.line.names.length > 0);
const time = computed(() => messageTime(props.line.startedAt, now.value));

const length = computed(() => {
    if (props.line.finishedAt === null) return null;

    const milliseconds = Date.parse(props.line.finishedAt) - Date.parse(props.line.startedAt);

    return milliseconds < LEAST_SHOWN_MILLISECONDS ? null : runTime(milliseconds);
});
</script>

<template>
    <DisclosureItem
        v-model:open="isOpen"
        variant="custom"
        :can-open="canOpen"
        class="border-b border-line"
        data-started-agent-activity-line
        :row-class="`flex min-h-9 w-full items-center gap-2.25 pr-6 pl-4 text-left text-field pointer-coarse:min-h-11 ${canOpen ? 'hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus' : ''}`"
    >
        <template #row>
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
                    data-started-agent-activity-end
                >
                    {{ line.failure ?? length }}
                </span>
            </template>
            <span class="flex-none text-small text-text-3 tabular-nums">{{ time }}</span>
        </template>
        <template #detail>
            <template v-if="line.opensToCall">
                <StartedAgentCallDetail :key="line.finishedAt ?? ''" :call-key="line.key" @close="isOpen = false" />
            </template>
            <template v-else>
                <ul class="grid gap-0.75 pr-6 pb-2 pl-14 text-small text-text-2" data-started-agent-activity-names>
                    <template v-for="name in line.names" :key="name">
                        <li class="[overflow-wrap:anywhere]">{{ shown(name) }}</li>
                    </template>
                </ul>
            </template>
        </template>
    </DisclosureItem>
</template>
