<script setup lang="ts">
import { computed, onMounted, ref, useId } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { giveFindingsLimits } from "@generated/types/plugins";
import type { FindingAgentData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { give } from "@generated/routes/plugins/findings";
import { filterValues, type FindingRun } from "../../composables/findingLinks";
import { numberText } from "../../composables/findingNumbers";
import { givenCount, type GivenFindings } from "../../composables/givenFindings";
import { refusalIn } from "../../composables/pluginRefusal";
import GivenRules from "./GivenRules.vue";

/**
 * Gives findings to an agent as a task, or as one for each file, with the rules they are of and the skill of each.
 */

// ----------[ Types ]----------

type Split = "one" | "file";

// ----------[ Setup ]----------

const props = defineProps<{
    run: FindingRun;
    given: GivenFindings;
    tasksLimit: number;
    agents: readonly FindingAgentData[] | undefined;
}>();

const emit = defineEmits<{
    close: [];
    done: [];
}>();

// ----------[ State ]----------

const split = ref<Split>("one");
const refused = ref<string | null>(null);

const form = useForm({
    title: translate("plugins.frontend.findings.repair", {
        findings: findingsText(givenCount(props.given)),
        files: filesText(props.given.files),
    }),
    agent: null as string | null,
});

// ----------[ Composables ]----------

const agentId = useId();

// ----------[ Computed ]----------

const agent = computed({
    get: () => form.agent ?? props.agents?.[0]?.value ?? null,
    set: (chosen) => (form.agent = chosen),
});

const splits = computed(() => [
    { value: "one" as const, label: translate("plugins.frontend.findings.one_task") },
    {
        value: "file" as const,
        label: translate("plugins.frontend.findings.per_file", { count: numberText(props.given.files) }),
        disabled: props.given.files > props.tasksLimit,
    },
]);

const tasks = computed(() => (split.value === "file" ? props.given.files : 1));
const canSend = computed(() => form.title.trim() !== "" && agent.value !== null);
const marks = computed(() => new Map(props.agents?.map((offered) => [offered.value, offered.mark])));

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.agents === undefined) router.reload({ only: ["agents"], preserveErrors: true });
});

// ----------[ Methods ]----------

function findingsText(count: number): string {
    return translate("plugins.frontend.findings.findings_count", { count, findings: numberText(count) });
}

function filesText(count: number): string {
    return translate("plugins.frontend.findings.files_count", { count, files: numberText(count) });
}

function send(): void {
    if (!canSend.value) return;

    form.transform((values) => ({
        title: values.title,
        agent: agent.value,
        isPerFile: split.value === "file",
        ...filterValues(props.given.filter),
        paths: props.given.paths,
        findings: props.given.findings,
    })).post(give.url({ plugin: props.run.pluginId, run: props.run.runId }), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: (page) => finish(refusalIn(page.flash)?.title ?? null),
    });
}

function finish(refusal: string | null): void {
    refused.value = refusal;
    if (refusal === null) emit("done");
}
</script>

<template>
    <Dialog open :title="translate('plugins.frontend.findings.give')" @close="emit('close')">
        <form class="flex flex-col gap-4 px-4 pt-3.5 pb-1.5" data-give-findings @submit.prevent="send">
            <Field
                v-model="form.title"
                :label="translate('plugins.frontend.findings.task')"
                :error="form.errors.title"
                :maxlength="giveFindingsLimits.title"
                @submit="send"
            />
            <div class="flex flex-col gap-1.5">
                <FieldLabel :for="agentId">{{ translate("plugins.frontend.findings.agent") }}</FieldLabel>
                <Select
                    :id="agentId"
                    v-model="agent"
                    :options="agents ?? []"
                    :disabled="agents === undefined"
                    :invalid="form.errors.agent !== undefined"
                >
                    <template #lead="{ option }">
                        <DriverIcon :mark="marks.get(String(option.value)) ?? null" :size="14" />
                    </template>
                </Select>
            </div>
            <template v-if="given.files > 1">
                <div class="flex flex-col gap-1.5">
                    <span class="field-label" aria-hidden="true">
                        {{ translate("plugins.frontend.findings.split") }}
                    </span>
                    <SegmentedControl
                        v-model="split"
                        fills
                        :label="translate('plugins.frontend.findings.split')"
                        :items="splits"
                    />
                </div>
            </template>
            <GivenRules :rules="given.rules" />
            <template v-if="refused">
                <FieldNote tone="error" role="alert">{{ refused }}</FieldNote>
            </template>
        </form>
        <template #footer>
            <GhostButton @click="emit('close')">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton :disabled="!canSend" :pending="form.processing" data-give-findings-send @click="send">
                {{ translate("plugins.frontend.findings.create_task", { count: tasks }) }}
            </PrimaryButton>
        </template>
    </Dialog>
</template>
