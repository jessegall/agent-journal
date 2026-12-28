<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef, watch } from "vue";
import FoldingCard from "@components/display/FoldingCard.vue";
import CardValue from "@components/feedback/CardValue.vue";
import ProcessMemory from "@components/feedback/ProcessMemory.vue";
import CardTerminal from "@components/terminal/CardTerminal.vue";
import PrintedCommand from "@components/terminal/PrintedCommand.vue";
import { useProcessOutput } from "@shared/processOutput";
import { translate } from "@shared/translate";
import type { ProcessItemData } from "@/generated/types/core";

/**
 * A process as a row of the list of processes: the card of the chat around which this one puts what only the list says,
 * its lane, its memory, its number and its agent. It opens in place with its command and what it prints, and reads
 * nothing while it is closed. The process the address names stands open and in sight.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ProcessItemData;
    isOpened?: boolean;
}>();

const OUTPUT_LABEL = translate("core.frontend.process.output");

// ----------[ State ]----------

const row = useTemplateRef<HTMLElement>("row");
const isOpen = ref(props.isOpened);
const wasOpen = ref(props.isOpened);

// ----------[ Composables ]----------

const output = useProcessOutput(
    () => props.item,
    () => isOpen.value,
);

// ----------[ Computed ]----------

const runningId = computed(() => (props.item.state.runningSince === null ? null : props.item.id));

/** The first of its words, such as Queued, stays the same while its place in the line or its time goes on. */
const state = computed(() => ({ label: props.item.state.words.split(" · ", 1)[0], tone: props.item.state.tone }));

const value = computed(() => {
    const { words, tone, ...run } = props.item.state;

    // One that waits its turn is as quiet here as on its card in the chat.
    return { ...run, phrase: words, tone: tone === "waiting" ? "quiet" : tone, processId: runningId.value } as const;
});

// ----------[ Watchers ]----------

watch(isOpen, (isShown) => {
    if (isShown) wasOpen.value = true;
});

watch(() => props.isOpened, showInPlace);

// ----------[ Lifecycle ]----------

onMounted(showInPlace);

// ----------[ Methods ]----------

function showInPlace(): void {
    if (!props.isOpened) return;

    isOpen.value = true;
    row.value?.scrollIntoView({ block: "nearest" });
}
</script>

<template>
    <div ref="row" :data-process="item.id">
        <FoldingCard
            v-model:open="isOpen"
            :label="item.type"
            :title="item.name"
            icon="command"
            :icon-status="item.iconStatus"
            is-always-marked
            :state="state"
            :is-quiet="item.hasEnded && item.iconStatus !== 'failed'"
            :action="item.stop"
            has-body
        >
            <template #value><CardValue class="pointer-events-none" :value="value" /></template>
            <template #facts="{ toggle }">
                <span class="hidden @max-[480px]:inline">{{ item.type }} · </span>
                <template v-if="item.lane">
                    <span data-process-lane>{{ item.lane }}</span>
                    ·
                </template>
                <template v-if="item.memory">
                    <span class="pointer-events-auto relative cursor-pointer" @click="toggle">
                        <ProcessMemory :memory="item.memory" :running-id="runningId" side="right" />
                    </span>
                    ·
                </template>
                {{ item.facts }}
            </template>
            <template v-if="wasOpen">
                <CardTerminal class="h-[190px]" :content="output" :label="OUTPUT_LABEL">
                    <PrintedCommand :command="item.command" :output="output" :empty-text="item.emptyText" />
                </CardTerminal>
            </template>
        </FoldingCard>
    </div>
</template>
