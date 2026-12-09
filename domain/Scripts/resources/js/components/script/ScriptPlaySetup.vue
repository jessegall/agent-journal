<script setup lang="ts">
import Textarea from "@components/form/Textarea.vue";
import Button from "@components/button/Button.vue";
import Select from "@components/form/Select.vue";
import type { ScriptExample, ScriptScenario } from "@generated/types/scripts";
import { computed, ref, watch } from "vue";

const props = defineProps<{
    recordings?: Record<string, string[]>;
    hookInputs?: Record<string, Record<string, string>>;
    examples?: ScriptExample[];
    events: Record<string, string[]>;
    canRun: boolean;
    canUseExample: boolean;
    pending: boolean;
    texts: Record<string, string>;
}>();
const emit = defineEmits<{ play: [scenario: ScriptScenario]; useExample: [source: string] }>();

const options = (values: string[]) => values.map((value) => ({ value, label: value }));
const protocols = computed(() => options(Object.keys(props.recordings ?? {})));
const protocol = ref(protocols.value[0]?.value ?? null);
const trigger = ref<string | null>(null);
const payload = ref("{}");
const error = ref(false);
const group = ref<string | null>(null);
const exampleId = ref<string | null>(null);
const groups = computed(() => options([...new Set((props.examples ?? []).map(({ group }) => group))]));
const entries = computed(() =>
    (props.examples ?? []).filter((entry) => group.value === null || entry.group === group.value),
);
const example = computed(() => entries.value.find(({ key }) => key === exampleId.value));
const choices = computed(() =>
    entries.value.map(({ key, title, level }) => ({ value: key, label: [title, level].join(" · ") })),
);
const triggers = computed(() => [
    ...options(Object.keys(props.events).map((name) => "EVENT " + name)),
    ...options(props.recordings?.[protocol.value ?? ""] ?? []),
]);
const fieldList = computed(() => props.events[trigger.value?.slice(6) ?? ""] ?? []);
const input = computed(() => props.hookInputs?.[protocol.value ?? ""]?.[trigger.value ?? ""]);
const sample = computed(() =>
    (props.examples ?? []).flatMap((entry) => entry.scenario.steps).find((step) => step.trigger === trigger.value),
);

watch(protocols, (choices) => {
    if (protocol.value === null) protocol.value = choices[0]?.value ?? null;
});
watch(group, () => {
    exampleId.value = null;
});
watch(protocol, () => {
    if (!triggers.value.some(({ value }) => value === trigger.value)) trigger.value = null;
});
watch([trigger, input], () => {
    if (trigger.value === null) return;
    payload.value = JSON.stringify(JSON.parse(input.value ?? sample.value?.payload ?? "{}"), null, 2);
    error.value = false;
});

function playDraft(): void {
    if (protocol.value === null || trigger.value === null) return;
    try {
        const value: unknown = JSON.parse(payload.value);
        if (typeof value !== "object" || value === null || Array.isArray(value)) {
            error.value = true;
            return;
        }
    } catch {
        error.value = true;
        return;
    }

    error.value = false;
    emit("play", {
        protocol: protocol.value,
        example: null,
        steps: [
            {
                trigger: trigger.value,
                payload: payload.value,
                expectedCommands: [],
                expectedExit: 0,
                reads: [],
                commandResults: [],
                expectsRefusal: false,
                expectsOutcome: false,
            },
        ],
    });
}

function playExample(): void {
    if (example.value === undefined) return;
    emit("play", { ...example.value.scenario, example: example.value.key });
}

function useExample(): void {
    if (example.value !== undefined) emit("useExample", example.value.source);
}
</script>

<template>
    <div class="space-y-4">
        <fieldset class="space-y-2">
            <legend class="text-small font-semibold">{{ texts.workingDraft }}</legend>
            <div class="flex flex-wrap items-center gap-2">
                <Select
                    v-model="protocol"
                    :options="protocols"
                    :placeholder="texts.testProtocol"
                    :aria-label="texts.testProtocol"
                />
                <Select
                    v-model="trigger"
                    :options="triggers"
                    :placeholder="texts.playTrigger"
                    :aria-label="texts.playTrigger"
                />
            </div>
            <template v-if="trigger !== null">
                <label class="block space-y-1 text-small">
                    <span>{{ texts.playData }}</span>
                    <Textarea
                        v-model="payload"
                        :rows="4"
                        spellcheck="false"
                        class="w-full font-mono"
                        :invalid="error"
                    />
                </label>
            </template>
            <template v-if="fieldList.length">
                <p class="text-small text-text-3">{{ texts.playFields }} · {{ fieldList.join(", ") }}</p>
            </template>
            <template v-if="error">
                <p class="text-small text-danger" role="alert">{{ texts.playInvalidData }}</p>
            </template>
            <Button
                variant="primary"
                :disabled="!canRun || trigger === null || protocol === null"
                :pending="pending"
                @click="playDraft"
            >
                {{ texts.play }}
            </Button>
        </fieldset>
        <fieldset class="space-y-2 border-t border-line pt-3">
            <legend class="text-small font-semibold">{{ texts.scriptExamples }}</legend>
            <template v-if="examples === undefined">
                <p role="status" class="text-small text-text-3">{{ texts.playExamplePending }}</p>
            </template>
            <template v-else>
                <div class="flex flex-wrap items-center gap-2">
                    <Select
                        v-model="group"
                        :options="groups"
                        :placeholder="texts.scriptExampleGroup"
                        :aria-label="texts.scriptExampleGroup"
                    />
                    <Select
                        v-model="exampleId"
                        :options="choices"
                        :placeholder="texts.scriptExamples"
                        :aria-label="texts.scriptExamples"
                    />
                </div>
                <template v-if="example !== undefined">
                    <details class="text-small">
                        <summary class="cursor-pointer">{{ texts.playPreview }}</summary>
                        <pre class="mt-1 max-h-48 overflow-auto rounded-menu bg-bg px-2 py-1">{{ example.source }}</pre>
                    </details>
                </template>
                <div class="flex flex-wrap gap-2">
                    <Button
                        variant="bordered"
                        :disabled="!canRun || example === undefined"
                        :pending="pending"
                        @click="playExample"
                    >
                        {{ texts.playExample }}
                    </Button>
                    <Button variant="bordered" :disabled="!canUseExample || example === undefined" @click="useExample">
                        {{ texts.useExample }}
                    </Button>
                </div>
            </template>
        </fieldset>
    </div>
</template>
