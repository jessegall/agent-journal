<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServiceRowData } from "@generated/types/settings";
import { computed, nextTick, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import CodeBlock from "@components/Text/CodeBlock.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import IconButton from "@components/button/IconButton.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { useCopy } from "@shared/clipboard";
import { serviceState } from "../../../settings/services";

const props = defineProps<{
    service: ServiceRowData;
    group: ServiceGroup;
    log: ServiceLogData | null;
    failed: boolean;
    isReported: boolean;
    isUpdating: boolean;
}>();
const emit = defineEmits<{ close: []; retry: [] }>();
const body = useTemplateRef<HTMLElement>("body");
const { copy } = useCopy();
const state = computed(() => serviceState(props.service, props.isReported, props.isUpdating));
const lines = computed(() => props.log?.text?.trimEnd().split("\n") ?? []);
const origin = computed(() => props.group === "engine" ? "updater snapshot" : "agent daemon");
const isFull = computed(() => props.log !== null && lines.value.length >= props.log.lineLimit);

function newest(): void {
    body.value?.scrollTo({ top: body.value.scrollHeight });
}

function copyLog(): void {
    if (props.log?.text !== undefined && props.log.text !== null) void copy(props.log.text);
}

watch(() => props.log, async () => {
    await nextTick();
    newest();
}, { immediate: true });
</script>

<template>
    <aside :aria-label="`Log for ${service.name}`" class="flex min-h-0 w-full flex-none flex-col border-l border-line bg-bg md:w-[min(540px,64%)]">
        <header class="flex shrink-0 items-start gap-2 border-b border-line px-4 py-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-mono font-medium [overflow-wrap:anywhere]">{{ service.name }}</h3>
                    <StateBadge v-bind="state" />
                </div>
                <p class="text-badge text-text-3 tabular-nums">
                    {{ lines.length }} {{ lines.length === 1 ? "line" : "lines" }} · {{ origin }}
                </p>
            </div>
            <IconButton icon="copy" label="Copy the log" :disabled="!log?.text" @click="copyLog" />
            <IconButton icon="close" label="Close the log" @click="emit('close')" />
        </header>
        <template v-if="failed">
            <EmptyState title="The log could not be read" role="alert" density="panel">
                <Button variant="bordered" size="sm" @click="emit('retry')">Retry</Button>
            </EmptyState>
        </template>
        <template v-else-if="log === null">
            <InlineLoading class="p-4">Reading the log…</InlineLoading>
        </template>
        <template v-else-if="lines.length === 0 || !log.text">
            <EmptyState title="No log lines available" density="panel" />
        </template>
        <template v-else>
            <div ref="body" class="min-h-0 flex-1 overflow-y-auto bg-term" tabindex="0" aria-label="Log lines">
                <CodeBlock wrap class="px-4 py-3 text-term-out"><template v-for="(line, index) in lines" :key="index"><span
                    :class="{ 'text-term-error': /\b(error|fatal|panic|failed)\b/i.test(line) }"
                >{{ line }}</span>{{ index < lines.length - 1 ? "\n" : "" }}</template></CodeBlock>
            </div>
            <template v-if="isFull">
                <div class="flex items-center justify-between gap-2 border-t border-line px-4 py-2 text-small text-text-3">
                    <template v-if="group === 'engine'">
                        <span>
                            For older lines, run <code class="font-mono">docker compose logs {{ service.name }}</code>.
                        </span>
                    </template>
                    <template v-else>
                        <span>Only the most recent lines are available here.</span>
                    </template>
                    <Button size="sm" variant="bordered" @click="newest">Newest lines</Button>
                </div>
            </template>
        </template>
    </aside>
</template>
