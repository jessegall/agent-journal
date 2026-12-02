<script setup lang="ts">
import { timeOfDayToTheSecond } from "@library/format";
import type { SubagentMessageData } from "@library/CoreTypes";

/**
 * A delegated job's messages, the brief first: each under who sent it, the child by its name and the parent as
 * Parent, with when.
 */
defineProps<{ messages: SubagentMessageData[]; childId: string; childName: string }>();
</script>

<template>
    <ul class="space-y-3 p-3">
        <template v-for="message in messages" :key="message.id">
            <li class="space-y-0.5">
                <div class="text-badge text-text-3">
                    {{ message.senderId === childId ? childName : "Parent" }}
                    <template v-if="message.sentAt"> · {{ timeOfDayToTheSecond(message.sentAt) }}</template>
                </div>
                <p class="text-body whitespace-pre-wrap">{{ message.body }}</p>
            </li>
        </template>
    </ul>
</template>
