<script setup lang="ts">
import { timeOfDayToTheSecond } from "@shared/format";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * The conversation a subagent shares with its parent, the brief first: each message under who sent it, with when.
 */
defineProps<{ entries: ChatEntryData[] | null }>();
</script>

<template>
    <ul class="space-y-3 p-3" :aria-label="entries === null ? 'Loading the subagent’s chat' : undefined" :aria-busy="entries === null">
        <template v-if="entries === null">
            <template v-for="entry in 3" :key="entry">
                <li class="space-y-1">
                    <SkeletonBar height="argument" width="36%" />
                    <SkeletonBar height="item" :width="entry === 2 ? '68%' : '84%'" />
                </li>
            </template>
        </template>
        <template v-else>
            <template v-for="entry in entries" :key="entry.id">
                <template v-if="entry.message">
                    <li class="space-y-0.5">
                        <div class="text-badge text-text-3">
                            {{ entry.authorLabel ?? entry.author }} · {{ timeOfDayToTheSecond(entry.createdAt) }}
                        </div>
                        <p class="text-body whitespace-pre-wrap">{{ entry.message.body }}</p>
                    </li>
                </template>
            </template>
        </template>
    </ul>
</template>
