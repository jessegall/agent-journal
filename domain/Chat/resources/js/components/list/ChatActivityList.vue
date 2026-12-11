<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { ChatActivityData } from "@generated/types/chat";

/**
 * The tools or subagents a chat's agent used, the newest first: each with its icon, its tool and what it was given.
 */
defineProps<{ lines: ChatActivityData[] | undefined; emptyText: string }>();
</script>

<template>
    <template v-if="lines === undefined">
        <div class="flex justify-center p-4"><Spinner /></div>
    </template>
    <template v-else-if="lines.length === 0">
        <EmptyState density="panel" :title="emptyText" />
    </template>
    <template v-else>
        <ol class="py-1" data-chat-activity>
            <template v-for="line in lines" :key="line.key">
                <li>
                    <ListItem variant="two" static>
                        <template #lead><Icon :name="line.icon" :size="14" /></template>
                        <template #title>{{ line.label }}</template>
                        <template v-if="line.line !== null" #subline>
                            <span class="font-mono">{{ line.line }}</span>
                        </template>
                    </ListItem>
                </li>
            </template>
        </ol>
    </template>
</template>
