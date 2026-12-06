<script setup lang="ts">
import { useAppContext } from "@shared/appContext";
import { keyedPost } from "@shared/keyedPost";
import Select from "@components/form/Select.vue";
import Spinner from "@components/feedback/Spinner.vue";
import { newRequestId } from "@shared/requestId";
import { changeAgentEffort, changeAgentModel } from "@shared/sessionStarts";
import type { AgentRunFactList, RestartSetting } from "@/generated/types/core";
import { computed, ref } from "vue";

/**
 * The Model and Effort of the agent's session, in its menu and on its page: only the models and efforts its driver
 * offers, and a change says only what changed.
 */
type RunningAgent = Pick<AgentRunFactList, "id" | "name" | "sessionId" | "sessionDriver" | "sessionModel" | "sessionEffort">;

const props = defineProps<{ agent: RunningAgent & { pendingRestart?: readonly RestartSetting[] } }>();
const emit = defineEmits<{ chose: [setting: "model" | "effort", value: string] }>();

const { drivers } = useAppContext();
const look = computed(() => drivers.value.find((each) => each.family === props.agent.sessionDriver));
const models = computed(() => (look.value?.models ?? []).map((model) => ({ value: model, label: model })));
const efforts = computed(() => (look.value?.efforts ?? []).map((effort) => ({ value: effort, label: effort })));
const changed = ref<string | null>(null);
const refusal = ref<string | null>(null);

function change(setting: "model" | "effort", value: string | null): void {
    const sessionId = props.agent.sessionId;

    if (sessionId === null || value === null) {
        return;
    }

    const key = newRequestId();
    const route = setting === "model" ? changeAgentModel : changeAgentEffort;
    refusal.value = null;
    keyedPost(route.url(props.agent.id), { sessionId, [setting]: value }, key, {
        onAccepted: () => {
            emit("chose", setting, value);
            changed.value = `You changed ${props.agent.name} to ${setting === "effort" ? `${value} effort` : value}`;
        },
        onRefused: (reason) => (refusal.value = reason ?? `The ${setting} was not changed.`),
        onUncertain: () => (refusal.value = `We could not confirm the ${setting} changed.`),
        onFinish: () => undefined,
    });
}
</script>

<template>
    <template v-if="agent.sessionId !== null && look">
        <div class="flex flex-col gap-1.5 border-b border-line px-3 py-2" data-agent-run-settings>
            <div class="flex items-center justify-between gap-1.5 text-small text-text-3">
                <span aria-hidden="true">Model</span>
                <template v-if="agent.pendingRestart?.includes('model')">
                    <span title="Restarting on the new model">
                        <Spinner />
                        <span class="sr-only">Restarting on the new model</span>
                    </span>
                </template>
                <Select
                    :model-value="agent.sessionModel"
                    :options="models"
                    aria-label="Model"
                    data-agent-model
                    @update:model-value="(chosen: string | null) => change('model', chosen)"
                />
            </div>
            <div class="flex items-center justify-between gap-1.5 text-small text-text-3">
                <span aria-hidden="true">Effort</span>
                <template v-if="agent.pendingRestart?.includes('effort')">
                    <span title="Restarting on the new effort">
                        <Spinner />
                        <span class="sr-only">Restarting on the new effort</span>
                    </span>
                </template>
                <Select
                    :model-value="agent.sessionEffort"
                    :options="efforts"
                    aria-label="Effort"
                    data-agent-effort
                    @update:model-value="(chosen: string | null) => change('effort', chosen)"
                />
            </div>
            <template v-if="changed">
                <p class="m-0 w-full text-small text-text-3" role="status" data-agent-run-change>
                    {{ changed }}
                </p>
            </template>
            <template v-if="refusal">
                <p class="m-0 w-full text-small text-danger" role="alert">{{ refusal }}</p>
            </template>
        </div>
    </template>
</template>
