<script setup lang="ts">
import { computed } from "vue";
import QuietLine from "@components/list/QuietLine.vue";
import type { AutomationRunMomentData } from "@generated/types/automation";
import type { ChatMomentEntryData } from "@generated/types/chat";
import { messageTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import { openAutomationId, openPanel } from "../../openAutomation";

/**
 * The runs of an automation in the conversation, each one quiet line of its time, its name and how it ended, which opens
 * the automation in its card.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: Pick<ChatMomentEntryData, "id" | "moment">[];
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const lines = computed(() =>
    props.entries.map((entry) => {
        const { label, automationId, panelHref, run } = entry.moment as AutomationRunMomentData;
        const outcome = run.reason === null ? run.outcome : `${run.outcome}: ${run.reason}`;
        const text = [messageTime(run.at, now.value), label, outcome].join(" · ");

        return { id: entry.id, automationId, panelHref, hasFailed: run.hasFailed, text };
    }),
);

// ----------[ Methods ]----------

function open(automationId: string, panelHref: string): void {
    openAutomationId.value = automationId;
    openPanel(panelHref);
}
</script>

<template>
    <div class="flex flex-col gap-1">
        <template v-for="line in lines" :key="line.id">
            <QuietLine
                :icon="line.hasFailed ? 'warning' : 'bolt'"
                :text="line.text"
                :class="{ 'text-tone-warn!': line.hasFailed }"
                data-automation-run-line
                @click="open(line.automationId, line.panelHref)"
            />
        </template>
    </div>
</template>
