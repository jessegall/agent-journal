<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import Select from "@components/form/Select.vue";
import { fillText } from "@shared/fillText";
import type { ScriptTestRunResource } from "@generated/types/scripts";
import { computed, ref, watch } from "vue";
import ScriptFlowchart from "./ScriptFlowchart.vue";
import { useScriptPlayback } from "./scriptPlayback";

const props = defineProps<{
    run: ScriptTestRunResource;
    texts: Record<string, string>;
    playRequested: boolean;
}>();
const emit = defineEmits<{ selectLine: [line: number] }>();
const selected = ref<number | null>(0);
const scenarios = computed(() => [
    { value: 0, label: props.texts.playAll },
    ...props.run.results.map(({ ordinal, trigger }) => ({ value: ordinal, label: trigger })),
]);
const trace = computed(() => {
    if (selected.value === 0) return props.run.results.flatMap(({ trace }) => trace);

    return props.run.results.find(({ ordinal }) => ordinal === selected.value)?.trace ?? [];
});
const isFinished = computed(() => props.run.isCancelled || props.run.results.length >= props.run.stepCount);
const { frame, path, position, playing, atEnd, advance, pause, play } = useScriptPlayback(trace);
const effect = computed(() => frame.value?.effects[0]);
const heading = computed(() => {
    if (effect.value?.type === "message") return props.texts.messageEffect;
    if (effect.value?.type === "command") return props.texts.commandEffect;
    return props.texts.guidanceEffect;
});
const receiver = computed(() => {
    if (effect.value?.type === "message") return props.texts.inboxReaders;
    if (effect.value?.type === "command") return props.texts.journalAction;
    return props.texts.scriptAgent;
});
const lineLabel = (line: number) => fillText(props.texts.line, { line });
const positionLabel = computed(() => fillText(props.texts.playPosition, { step: position.value + 1, total: trace.value.length }));
let played = "";

watch(() => props.run.id, () => { selected.value = 0; });
watch([trace, () => props.playRequested, isFinished], ([steps, requested, finished]) => {
    if (steps.length === 0 || !requested || !finished || played === props.run.id) return;
    played = props.run.id;
    play();
}, { immediate: true });
</script>

<template>
    <section class="space-y-3 border-b border-line px-4 py-3" :aria-label="texts.playStage">
        <template v-if="isFinished && !trace.length">
            <p class="text-small text-text-3">{{ texts.playNoTrace }}</p>
        </template>
        <template v-if="trace.length">
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="scenarios.length > 2">
                    <Select v-model="selected" :options="scenarios"
                        :placeholder="texts.playResult" :aria-label="texts.playResult" />
                </template>
                <Button size="sm" variant="bordered" @click="playing ? pause() : play()">
                    {{ playing ? texts.pause : texts.replay }}
                </Button>
                <Button size="sm" variant="bordered" :disabled="atEnd" @click="advance">{{ texts.nextStep }}</Button>
                <span class="ml-auto text-small text-text-3">{{ positionLabel }}</span>
            </div>

            <div class="space-y-2 rounded-menu border border-border-2 bg-bg p-3" aria-live="polite">
                <p class="break-words text-small font-semibold">{{ frame?.label }}</p>
                <template v-if="frame?.port">
                    <p class="font-mono text-small text-text-3">{{ frame.port }}</p>
                </template>
                <Transition name="effect" mode="out-in">
                    <template v-if="effect">
                        <div :key="frame?.node" class="space-y-2 text-small">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 rounded-menu bg-bg-2 px-2 py-1">
                                    <Icon :name="effect.type === 'guidance' ? 'activity' : 'agents'" :size="14" />
                                    {{ effect.type === "guidance" ? texts.journalAction : texts.scriptAgent }}
                                </span>
                                <Icon name="arrow" :size="16" class="shrink-0 text-tone-good" />
                                <span class="flex items-center gap-1.5 rounded-menu bg-tone-good/10 px-2 py-1 text-tone-good">
                                    <Icon :name="effect.type === 'command' ? 'activity' : 'agents'" :size="14" />
                                    {{ receiver }}
                                </span>
                            </div>
                            <p class="break-words rounded-menu bg-bg-2 px-2 py-1">
                                <strong>{{ heading }}</strong> · {{ effect.text }}
                            </p>
                            <template v-if="effect.inbox">
                                <p class="break-words font-mono text-text-3">{{ effect.inbox }}</p>
                            </template>
                        </div>
                    </template>
                </Transition>
            </div>
            <template v-if="run.flow">
                <ScriptFlowchart :flowchart="run.flow" :line-label="lineLabel" :path="path"
                    @select-line="emit('selectLine', $event)" />
            </template>
        </template>
    </section>
</template>

<style scoped>
.effect-enter-active, .effect-leave-active { transition: opacity .18s ease, transform .18s ease; }
.effect-enter-from, .effect-leave-to { opacity: 0; transform: translateX(-8px); }
@media (prefers-reduced-motion: reduce) {
    .effect-enter-active, .effect-leave-active { transition: none; }
}
</style>
