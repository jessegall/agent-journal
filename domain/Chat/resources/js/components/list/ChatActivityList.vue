<script setup lang="ts">
import JsonTree from "@components/display/JsonTree.vue";
import Icon from "@components/icon/Icon.vue";
import DisclosureItem from "@components/list/DisclosureItem.vue";
import LoadedList from "@components/list/LoadedList.vue";
import type { ChatActivityData, ChatPanelData } from "@generated/types/chat";

/**
 * The tools or subagents a chat's agent used, the newest first: each with its icon, its tool and what it was given,
 * opening to its whole input and output as JSON that folds open and shut.
 */
defineProps<{
    lines: ChatActivityData[] | undefined;
    empty: ChatPanelData["emptyNotice"];
    inputLabel: string;
    outputLabel: string;
    noOutputText: string;
    isOpenByDefault?: boolean;
}>();
</script>

<template>
    <LoadedList v-slot="{ items }" :items="lines" :empty="empty">
        <ol data-chat-activity>
            <template v-for="line in items" :key="line.key">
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
    </LoadedList>
</template>
