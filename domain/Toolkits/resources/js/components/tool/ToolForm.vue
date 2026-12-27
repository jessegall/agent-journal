<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Icon from "@components/icon/Icon.vue";
import Select from "@components/form/Select.vue";
import ToolCommandRow from "./ToolCommandItem.vue";
import { unusedPrograms, withStep, type ToolDraft } from "../../composables/toolDraft";
import { translate } from "@shared/translate";
import { customToolLimits } from "@generated/types/toolkits";
import type { ToolEditorData, ToolReviewData } from "@generated/types/toolkits";

/**
 * The fields of a new tool: its name, the install step that puts it on an image, the commands agents type with the
 * program of the step each runs, and its check. Each field says what the server found wrong with it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editor: ToolEditorData;
    review: ToolReviewData | null;
}>();

const draft = defineModel<ToolDraft>({ required: true });

// ----------[ Computed ]----------

const unused = computed(() => unusedPrograms(draft.value, props.editor));

const stepChoices = computed(() =>
    props.editor.steps.map((step) => ({ value: step.key, label: step.name, note: noteOf(step.programs, step.source) })),
);

const name = computed({
    get: () => draft.value.name,
    set: (value: string) => (draft.value = { ...draft.value, name: value }),
});

const probe = computed({
    get: () => draft.value.probe,
    set: (value: string) => (draft.value = { ...draft.value, probe: value }),
});

const step = computed({
    get: () => draft.value.step || null,
    set: chooseStep,
});

// ----------[ Methods ]----------

function noteOf(programs: string[], source: string): string {
    return `${programs.join(" ")} · ${source}`;
}

function chooseStep(key: string | null): void {
    const chosen = props.editor.steps.find((found) => found.key === key);

    if (chosen) draft.value = withStep(draft.value, chosen);
}

function renameCommand(position: number, value: string): void {
    const commands = draft.value.commands.map((command, at) =>
        at === position ? { ...command, name: value } : command,
    );

    draft.value = { ...draft.value, commands };
}

function removeCommand(position: number): void {
    draft.value = { ...draft.value, commands: draft.value.commands.filter((_, at) => at !== position) };
}

function addCommand(): void {
    const program = unused.value[0];

    if (program) draft.value = { ...draft.value, commands: [...draft.value.commands, { name: program, program }] };
}
</script>

<template>
    <div class="flex flex-col gap-4 p-4" data-tool-form>
        <Field
            v-model="name"
            :label="translate('toolkits.frontend.tool.name')"
            :placeholder="translate('toolkits.frontend.tool.name_placeholder')"
            :error="review?.nameProblem ?? undefined"
            :maxlength="customToolLimits.name"
            data-tool-name
        />
        <Field :label="translate('toolkits.frontend.tool.step')" :hint="translate('toolkits.frontend.tool.step_hint')">
            <template #default="{ id, describedBy }">
                <Select
                    :id="id"
                    v-model="step"
                    :aria-describedby="describedBy"
                    :placeholder="translate('toolkits.frontend.tool.step_placeholder')"
                    :options="stepChoices"
                    data-tool-step
                />
            </template>
        </Field>
        <div>
            <PageActionButton :action="editor.archive" />
        </div>
        <div>
            <FieldLabel>{{ translate("toolkits.frontend.tool.commands") }}</FieldLabel>
            <FieldNote tone="hint" class="mb-2">{{ translate("toolkits.frontend.tool.commands_hint") }}</FieldNote>
            <div class="flex flex-col gap-1.5">
                <template v-for="(command, position) in draft.commands" :key="command.program">
                    <ToolCommandRow
                        :command="command"
                        :error="review?.commands[position]?.problem ?? ''"
                        @rename="renameCommand(position, $event)"
                        @remove="removeCommand(position)"
                    />
                </template>
            </div>
            <template v-if="unused.length > 0">
                <GhostButton class="mt-1.5" data-tool-add-command @click="addCommand">
                    <Icon name="plus" :size="13" />
                    {{ translate("toolkits.frontend.tool.add_command") }}
                </GhostButton>
            </template>
        </div>
        <Field
            v-model="probe"
            :label="translate('toolkits.frontend.tool.probe')"
            :hint="translate('toolkits.frontend.tool.probe_hint')"
            data-tool-probe
        />
    </div>
</template>
