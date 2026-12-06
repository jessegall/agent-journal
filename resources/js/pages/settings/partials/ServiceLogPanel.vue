<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServiceListItemData } from "@generated/types/settings";
import { computed, nextTick, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import CodeBlock from "@components/Text/CodeBlock.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import IconButton from "@components/button/IconButton.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import TerminalScreen from "@components/display/TerminalScreen.vue";
import CopyButton from "@components/button/CopyButton.vue";
import { serviceState } from "../../../settings/services";

const props = defineProps<{
    name: string;
    service?: ServiceListItemData;
    group: ServiceGroup;
    log: ServiceLogData | null;
    failed: boolean;
    isReported: boolean;
    isUpdating: boolean;
}>();
const emit = defineEmits<{ close: []; retry: [] }>();
const screen = useTemplateRef<InstanceType<typeof TerminalScreen>>("screen");
const state = computed(() => props.service && serviceState(props.service, props.isReported, props.isUpdating));
const lines = computed(() => props.log?.text?.trimEnd().split("\n") ?? []);
const origin = computed(() => props.group === "engine" ? "updater snapshot" : "agent daemon");
const isFull = computed(() => props.log !== null && lines.value.length >= props.log.lineLimit);

function newest(): void {
    screen.value?.showNewestLines();
}

watch(() => props.log, async () => {
    await nextTick();
    newest();
}, { immediate: true });
</script>

<template>
    <aside :aria-label="`Log for ${name}`" class="flex min-h-0 w-full flex-none flex-col border-l border-line bg-bg md:w-[min(540px,64%)]">
        <header class="flex shrink-0 items-start gap-2 border-b border-line px-4 py-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-mono font-medium [overflow-wrap:anywhere]">{{ name }}</h3>
                    <StateBadge v-if="state" v-bind="state" />
                    <StateBadge v-else label="Status unavailable" />
                </div>
                <p class="text-badge text-text-3 tabular-nums">
                    {{ lines.length }} {{ lines.length === 1 ? "line" : "lines" }} · {{ origin }}
                </p>
            </div>
            <CopyButton :text="log?.text || null" label="Copy the log" />
            <IconButton icon="close" label="Close the log" @click="emit('close')" />
        </header>
        <template v-if="failed">
            <EmptyState title="The log could not be read" role="alert" density="panel">
                <Button variant="bordered" size="sm" @click="emit('retry')">Retry</Button>
            </EmptyState>
        </template>
        <template v-else-if="log === null">
            <SkeletonLines height="item" :count="8" label="Reading the log" class="min-h-0 flex-1" />
        </template>
        <template v-else-if="lines.length === 0 || !log.text">
            <EmptyState title="No log lines available" density="panel" />
        </template>
        <template v-else>
            <TerminalScreen ref="screen" tabindex="0" aria-label="Log lines">
                <CodeBlock wrap class="px-4 py-3"><template v-for="(line, index) in lines" :key="index"><span
                    :class="{ 'text-term-error': /\b(error|fatal|panic|failed)\b/i.test(line) }"
                >{{ line }}</span>{{ index < lines.length - 1 ? "\n" : "" }}</template></CodeBlock>
            </TerminalScreen>
            <template v-if="isFull">
                <div class="flex items-center justify-between gap-2 border-t border-line px-4 py-2 text-small text-text-3">
                    <template v-if="group === 'engine'">
                        <span>
                            For older lines, run <code class="font-mono">docker compose logs {{ name }}</code>.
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
