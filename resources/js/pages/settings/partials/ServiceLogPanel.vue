<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import { clockTime } from "@shared/format";
import { useCopy } from "@shared/useCopy";
import type { LogLineData, ServiceLogData, ServicesData } from "@/generated/types/core";
import { computed, nextTick, useTemplateRef, watch } from "vue";

/**
 * The log of the open container in the panel beside the services: its name with the button to copy it, a note when
 * older lines were left out, and the lines with their time, read again every few seconds. The lines scroll inside the
 * panel, both ways, and start at the newest.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    serviceLog: ServiceLogData;
    services: ServicesData;
}>();

defineOptions({
    inheritAttrs: false,
});

const POLL_INTERVAL = 10000;

// ----------[ State ]----------

const body = useTemplateRef<HTMLDivElement>("body");

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const text = computed(() => props.serviceLog.lines.map(lineText).join("\n"));

// ----------[ Watchers ]----------

watch(() => props.serviceLog.container, scrollToNewest, { immediate: true });

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["serviceLog"] }, { background: "pause" });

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
    <section class="absolute inset-0 flex min-h-0 flex-col bg-bg-2" data-service-log>
        <header class="flex flex-none items-center gap-2 border-b border-line py-2 pr-2 pl-4">
            <h3 class="min-w-0 flex-1 truncate font-mono text-body font-medium">{{ serviceLog.container }}</h3>
            <IconButton icon="copy" size="sm" :label="services.labels.copyLog" @click="copyLog" />
        </header>
        <template v-if="serviceLog.cutNote">
            <NoteBox role="status">{{ serviceLog.cutNote }}</NoteBox>
        </template>
        <div ref="body" class="min-h-0 flex-1 overflow-auto bg-term py-2 font-mono text-badge leading-[1.55]">
            <template v-if="serviceLog.lines.length > 0">
                <template v-for="(line, index) in serviceLog.lines" :key="index">
                    <div class="flex w-max gap-2.5 px-3.5">
                        <span class="w-16 flex-none text-term-dim tabular-nums">{{ timeOf(line) }}</span>
                        <span class="whitespace-pre text-term-out" v-text="line.text"></span>
                    </div>
                </template>
            </template>
            <template v-else>
                <p class="px-3.5 text-term-dim">{{ services.labels.emptyLog }}</p>
            </template>
        </div>
    </section>
</template>
