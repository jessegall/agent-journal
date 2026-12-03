<script setup lang="ts">
import { timeOfDayToTheSecond } from "@library/format";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * The conversation a subagent shares with its parent, the brief first: each message under who sent it, with when.
 */
defineProps<{ entries: ChatEntryData[] }>();
</script>

<template>
    <ul class="space-y-3 p-3">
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
    </ul>
</template>
