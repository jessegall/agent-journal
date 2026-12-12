<script setup lang="ts">
import JsonTree from "@components/display/JsonTree.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import DisclosureItem from "@components/list/DisclosureItem.vue";
import type { ChatActivityData } from "@generated/types/chat";

/**
 * The tools or subagents a chat's agent used, the newest first: each with its icon, its tool and what it was given,
 * opening to its whole input and output as JSON that folds open and shut.
 */
defineProps<{
    lines: ChatActivityData[] | undefined;
    emptyText: string;
    emptyLine: string;
    emptyIcon: IconName;
    inputLabel: string;
    outputLabel: string;
    noOutputText: string;
    isOpenByDefault?: boolean;
}>();
</script>

<template>
    <template v-if="lines === undefined">
        <div class="flex justify-center p-4"><Spinner /></div>
    </template>
    <template v-else-if="lines.length === 0">
        <EmptyState density="panel" fill :icon="emptyIcon" :title="emptyText" :text="emptyLine" />
    </template>
    <template v-else>
        <ol data-chat-activity>
            <template v-for="line in lines" :key="line.key">
                <DisclosureItem variant="single" :is-open-by-default="isOpenByDefault">
                    <template #lead><Icon :name="line.icon" :size="14" /></template>
                    <template #title>
                        <span class="flex min-w-0 items-baseline gap-2">
                            <span class="shrink-0">{{ line.label }}</span>
                            <template v-if="line.line !== null">
                                <span
                                    class="min-w-0 truncate font-mono text-[11px] text-text-3"
                                    data-chat-activity-detail
                                    >{{ line.line }}</span
                                >
                            </template>
                        </span>
                    </template>
                    <template #detail>
                        <div class="flex flex-col gap-2.5 px-3 pt-2 pb-3">
                            <JsonTree :heading="inputLabel" :text="line.input" />
                            <template v-if="line.output !== null">
                                <JsonTree :heading="outputLabel" :text="line.output" />
                            </template>
                            <template v-else>
                                <p class="text-small text-text-3" data-chat-activity-no-output>{{ noOutputText }}</p>
                            </template>
                        </div>
                    </template>
                </DisclosureItem>
            </template>
        </ol>
    </template>
</template>
