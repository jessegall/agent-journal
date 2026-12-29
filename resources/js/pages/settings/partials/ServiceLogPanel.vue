<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import LoadingBar from "@components/feedback/LoadingBar.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import ServiceLogLines from "@/pages/settings/partials/ServiceLogLines.vue";
import { useCopy } from "@shared/useCopy";
import type { LogLineData, ServiceLogData, ServicesData } from "@/generated/types/core";
import { computed } from "vue";

/**
 * The log of the open container in the panel beside the services: its name with the button to copy it, a note when
 * older lines were left out, and the lines with their time, read again every few seconds. The lines scroll inside the
 * panel, both ways, and start at the newest.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    serviceLog?: ServiceLogData;
    services: ServicesData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const text = computed(() => props.serviceLog?.lines.map(lineText).join("\n") ?? "");

// ----------[ Methods ]----------

function lineText(line: LogLineData): string {
    return line.text;
}

function copyLog(): void {
    void copy(text.value);
}
</script>

<template>
    <template v-if="serviceLog">
        <section class="absolute inset-0 flex min-h-0 flex-col bg-bg-2" data-service-log>
            <header class="flex flex-none items-center gap-2 border-b border-line py-2 pr-2 pl-4">
                <h3 class="min-w-0 flex-1 truncate font-mono text-body font-medium">{{ serviceLog.container }}</h3>
                <IconButton icon="copy" size="sm" :label="services.labels.copyLog" @click="copyLog" />
            </header>
            <template v-if="serviceLog.note">
                <NoteBox role="status">{{ serviceLog.note }}</NoteBox>
            </template>
            <div class="min-h-0 flex-1">
                <TerminalScreen :content="serviceLog.lines">
                    <template v-if="serviceLog.lines.length > 0">
                        <ServiceLogLines :service-log="serviceLog" />
                    </template>
                    <template v-else>
                        <p class="px-3.5 py-2 text-term-dim">{{ services.labels.emptyLog }}</p>
                    </template>
                </TerminalScreen>
            </div>
        </section>
    </template>
    <template v-else>
        <div class="absolute inset-0 bg-bg-2">
            <LoadingBar is-loading />
        </div>
    </template>
</template>
