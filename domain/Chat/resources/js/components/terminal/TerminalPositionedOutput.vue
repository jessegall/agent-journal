<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import type { InfiniteScrollRef } from "@inertiajs/core";
import type { TerminalScrollScopeData } from "@generated/types/chat";
import { nextTick, onBeforeUnmount, useTemplateRef, watch } from "vue";
import EarlierLinesButton from "./EarlierLinesButton.vue";
import type { TerminalLine } from "../../composables/terminalLines";
import { useTerminalOutput } from "../../composables/useTerminalOutput";

const props = defineProps<{ scope: TerminalScrollScopeData; dock: boolean; placement: string; running?: boolean }>();
const emit = defineEmits<{ expired: [] }>();
const scroll = useTemplateRef<InfiniteScrollRef>("scroll");
const element = useTemplateRef<HTMLElement>("element");
const key = "terminal-position:" + props.placement + ":" + props.scope.runId;
const output = useTerminalOutput(props.scope, scroll, props.dock, key, () => emit("expired"));

function itemsElement(): HTMLElement | undefined {
    return element.value?.querySelector<HTMLElement>("[data-terminal-items]") ?? undefined;
}

function viewport(): HTMLElement | undefined {
    return itemsElement()?.closest<HTMLElement>("[data-terminal-lines], [data-terminal-log]") ?? undefined;
}

function rememberPosition(): void {
    const box = viewport();
    if (box === undefined || box.scrollHeight - box.clientHeight - box.scrollTop < 8) return;

    const top = box.getBoundingClientRect().top;
    const item = [...(itemsElement()?.children ?? [])].find((line) => line.getBoundingClientRect().bottom > top);
    const line = output.lines.value.find((candidate) => candidate.key === (item as HTMLElement | undefined)?.dataset.byteLine);

    if (line !== undefined && item !== undefined) {
        output.keepPosition({ stream: line.stream, byte: line.byte, top: item.getBoundingClientRect().top - top });
    }
}

watch(output.restore, (anchor) => {
    if (anchor === undefined) return;
    void nextTick(() => {
        const box = viewport();
        const item = itemsElement()?.querySelector<HTMLElement>(
            '[data-byte-line="' + CSS.escape(anchor.stream + ":" + anchor.byte) + '"]',
        );
        if (box !== undefined && item !== null && item !== undefined) {
            box.scrollTop += item.getBoundingClientRect().top - box.getBoundingClientRect().top - anchor.top;
        }
    });
});

function previous(): void {
    rememberPosition();
    output.earlier();
}

defineSlots<{ default(props: { lines: TerminalLine[] }): unknown }>();
onBeforeUnmount(rememberPosition);
watch(() => props.running, output.wake);
</script>

<template>
    <template v-if="output.current.value">
        <InfiniteScroll
            ref="scroll"
            :data="scope.output"
            :params="output.parameters"
            :items-element="itemsElement"
            manual
            preserve-url
        >
            <template #previous="{ hasMore, loading }">
                <template v-if="hasMore || output.hasHiddenLines.value">
                    <EarlierLinesButton :is-reading="loading" :has-failed="output.failed.value" @read="previous" />
                </template>
            </template>
            <div ref="element" @scroll.capture.passive="rememberPosition"><slot :lines="output.lines.value" /></div>
            <template v-if="output.run.value?.isIncomplete">
                <p class="text-small text-term-dim">Output capture is incomplete.</p>
            </template>
        </InfiniteScroll>
    </template>
    <template v-else-if="output.refused.value">
        <p class="text-small text-term-dim">The output is unavailable.</p>
    </template>
    <template v-else-if="!output.failed.value">
        <p class="text-small text-term-dim">Reading the output…</p>
    </template>
    <template v-if="output.failed.value">
        <EarlierLinesButton :is-reading="false" :has-failed="true" @read="output.retry" />
    </template>
</template>
