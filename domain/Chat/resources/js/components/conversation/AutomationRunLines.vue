<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, inject } from "vue";
import QuietLine from "@components/list/QuietLine.vue";
import type { AutomationRunMomentData, ChatMomentEntryData } from "@generated/types/chat";
import { automations as automationsPage } from "@generated/routes/chats";
import { messageTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { conversationKey } from "../../conversationHost";
import { openAutomationId } from "../../openAutomation";

/**
 * The runs of an automation in the conversation, each one quiet line of its time, its name and how it ended, which opens
 * the automation in its card.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: Pick<ChatMomentEntryData, "id" | "moment">[];
}>();

// ----------[ Composables ]----------

const chatKey = inject(conversationKey)!;
const now = useNow();

// ----------[ Computed ]----------

const lines = computed(() =>
    props.entries.map((entry) => {
        const { label, automationId, run } = entry.moment as AutomationRunMomentData;
        const outcome = run.reason === null ? run.outcome : `${run.outcome}: ${run.reason}`;
        const text = [messageTime(run.at, now.value), label, outcome].join(" · ");

        return { id: entry.id, automationId, hasFailed: run.hasFailed, text };
    }),
);

// ----------[ Methods ]----------

function open(automationId: string): void {
    openAutomationId.value = automationId;
    router.visit(automationsPage(chatKey()), { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div class="flex flex-col gap-1">
        <QuietLine
            v-for="line in lines"
            :key="line.id"
            :icon="line.hasFailed ? 'warning' : 'bolt'"
            :text="line.text"
            :class="{ 'text-tone-warn!': line.hasFailed }"
            data-automation-run-line
            @click="open(line.automationId)"
        />
    </div>
</template>
