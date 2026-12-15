<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import { clockTime } from "@shared/format";
import { useCopy } from "@shared/useCopy";
import type { LogLineData, ServiceLogData, ServicesLabelsData } from "@/generated/types/core";
import { computed, nextTick, useTemplateRef, watch } from "vue";

/**
 * The log of the chosen container beside the list: its title, a note when older lines were left out, the lines with
 * their time, and the buttons to copy and close it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    log: ServiceLogData;
    labels: ServicesLabelsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const body = useTemplateRef<HTMLDivElement>("body");

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const text = computed(() => props.log.lines.map(lineText).join("\n"));

// ----------[ Watchers ]----------

watch(() => props.log.container, scrollToNewest, { immediate: true });

// ----------[ Methods ]----------

async function scrollToNewest(): Promise<void> {
    await nextTick();

    if (body.value) {
        body.value.scrollTop = body.value.scrollHeight;
    }
}

function lineText(line: LogLineData): string {
    return line.text;
}

function timeOf(line: LogLineData): string {
    return line.time === null ? "" : clockTime(line.time);
}

function copyLog(): void {
    void copy(text.value);
}
</script>

<template>
    <aside class="flex min-h-0 w-[420px] flex-none flex-col border-l border-line bg-bg-2" data-service-log>
        <header class="flex items-center gap-2 border-b border-line py-2 pr-2 pl-4">
            <h3 class="min-w-0 flex-1 truncate font-mono text-body font-medium">{{ log.container }}</h3>
            <IconButton icon="copy" size="sm" :label="labels.copyLog" @click="copyLog" />
            <IconButton icon="close" size="sm" :label="labels.closeLog" @click="emit('close')" />
        </header>
        <template v-if="log.cutNote">
            <NoteBox role="status">{{ log.cutNote }}</NoteBox>
        </template>
        <div ref="body" class="min-h-0 flex-1 overflow-auto bg-term py-2 font-mono text-badge leading-[1.55]">
            <template v-if="log.lines.length > 0">
                <template v-for="(line, index) in log.lines" :key="index">
                    <div class="flex w-max gap-2.5 px-3.5">
                        <span class="w-16 flex-none text-term-dim tabular-nums">{{ timeOf(line) }}</span>
                        <span class="whitespace-pre text-term-out" v-text="line.text"></span>
                    </div>
                </template>
            </template>
            <template v-else>
                <p class="px-3.5 text-term-dim">{{ labels.emptyLog }}</p>
            </template>
        </div>
    </aside>
</template>
