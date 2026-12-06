<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, ref, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import DraftedBanner from "@components/feedback/DraftedBanner.vue";
import Field from "@components/form/Field.vue";
import FormErrors from "@components/form/FormErrors.vue";
import Icon from "@components/icon/Icon.vue";
import Select from "@components/form/Select.vue";
import { useProjectChoice } from "@shared/useProjectChoice";
import type { SequenceEditorSectionData } from "@generated/types/sequences";
import { canMove, emptyStep, errorsByStep, moveStep, moveTo, oppositeOf, removeStep } from "../../sequenceDraft";
import type { Direction, FocusAfter } from "../../sequenceDraft";
import HintText from "@components/Text/HintText.vue";

/**
 * The steps of a sequence definition as an editable list: each row holds Step title, Runs when and Done when, a drag
 * handle, Move up, Move down and Remove, keeping the focus on the moved or nearest row. Saving sends the draft; errors
 * show beside their field and a failed save keeps every text.
 */
const props = defineProps<SequenceEditorSectionData>();
// A new sequence belongs to a project, or to none (Global); an existing one keeps its own.
const projectChoice = useProjectChoice(() => true);
const { project, isAsked: isProjectRequested, options: projectOptions } = projectChoice;

const name = ref(props.name);
const steps = ref([...props.steps]);
const form = useForm<Record<string, string>>({});
const root = useTemplateRef<HTMLElement>("root");
const addWrap = useTemplateRef<HTMLElement>("addWrap");
const dragging = ref<string | null>(null);

const parsed = computed(() => errorsByStep(form.errors));

function setStepScript(id: string, field: "conditionScript" | "actionScript", value: string): void {
    steps.value = steps.value.map(step => step.id === id ? { ...step, [field]: value } : step);
}

function stepElement(id: string): HTMLElement | null {
    return root.value?.querySelector<HTMLElement>(`[data-step="${id}"]`) ?? null;
}

function focusAfter(target: FocusAfter): void {
    void nextTick(() => {
        if (target.kind === "add") {
            addWrap.value?.querySelector<HTMLElement>("button")?.focus();

            return;
        }

        stepElement(target.id)?.querySelector<HTMLElement>("input")?.focus();
    });
}

function add(): void {
    const step = emptyStep(crypto.randomUUID());

    steps.value = [...steps.value, step];
    focusAfter({ kind: "step", id: step.id });
}

function remove(id: string): void {
    const result = removeStep(steps.value, id);

    steps.value = result.steps;
    focusAfter(result.focus);
}

function move(id: string, direction: Direction): void {
    steps.value = moveStep(steps.value, id, direction);

    void nextTick(() => {
        const available: Direction = canMove(steps.value, id, direction) ? direction : oppositeOf(direction);

        stepElement(id)?.querySelector<HTMLElement>(`[data-move="${available}"]`)?.focus();
    });
}

function startDrag(event: PointerEvent, id: string): void {
    event.preventDefault();
    dragging.value = id;

    function dragStepTo(at: PointerEvent): void {
        const items = [...(root.value?.querySelectorAll<HTMLElement>("[data-step]") ?? [])].filter(
            (item) => item.dataset.step !== id,
        );
        const index = items.findIndex((item) => at.clientY < item.getBoundingClientRect().top + item.offsetHeight / 2);

        steps.value = moveTo(steps.value, id, index === -1 ? items.length : index);
    }

    function stop(): void {
        window.removeEventListener("pointermove", dragStepTo);
        window.removeEventListener("pointerup", stop);
        dragging.value = null;
    }

    window.addEventListener("pointermove", dragStepTo);
    window.addEventListener("pointerup", stop);
}

function save(): void {
    if (form.processing) return;

    form.transform(() => projectChoice.withProject({
            name: name.value,
            version: props.version ?? null,
            // Keyed by each step's id, so a refused field comes back named by the step it belongs to.
            steps: Object.fromEntries(
                steps.value.map((step) => [
                    step.id,
                    {
                        id: step.id, title: step.title, runs_when: step.runsWhen, done_when: step.doneWhen,
                        condition_script: step.conditionScript || null, action_script: step.actionScript || null,
                    },
                ]),
            ),
    })).submit(props.method === "PATCH" ? "patch" : "post", props.saveAddress, {
        errorBag: "sequence",
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => void nextTick(() => document.querySelector<HTMLElement>("[data-edit-steps]")?.focus()),
    });
}
</script>

<template>
    <form ref="root" class="flex min-w-0 flex-col gap-3 p-4" data-sequence-editor @submit.prevent="save">
        <h2 class="text-title font-semibold">{{ method === "PATCH" ? "Edit sequence" : "New sequence" }}</h2>
        <template v-if="draftedBy !== undefined">
            <DraftedBanner :agent="draftedBy" />
        </template>
        <FormErrors :errors="Object.fromEntries(parsed.others.map((message, index) => [`other-${index}`, message]))" />
        <template v-if="method !== 'PATCH' && isProjectRequested">
            <Select v-model="project" :options="projectOptions" placeholder="Choose a project" data-sequence-project />
        </template>
        <Field v-model="name" label="Name" :error="form.errors.name" />
        <template v-if="steps.length === 0">
            <HintText>This sequence has no steps yet.</HintText>
        </template>
        <ol class="m-0 flex list-none flex-col gap-2 p-0">
            <template v-for="(step, index) in steps" :key="step.id">
                <li
                    :data-step="step.id"
                    class="flex gap-2 rounded-card border border-line p-2"
                    :class="dragging === step.id && 'bg-sel'"
                >
                    <IconButton
                        icon="dots-vertical"
                        :label="`Drag step ${index + 1}`"
                        class="self-start cursor-grab active:cursor-grabbing"
                        @pointerdown="startDrag($event, step.id)"
                    />
                    <div class="grid min-w-0 flex-1 grid-cols-1 gap-2 @2xl:grid-cols-3">
                        <Field v-model="step.title" label="Step title" :error="parsed.byStep[step.id]?.title" />
                        <Field v-model="step.runsWhen" label="Runs when" :error="parsed.byStep[step.id]?.runsWhen" />
                        <Field :model-value="step.conditionScript ?? ''" label="Condition script ID"
                            @update:model-value="setStepScript(step.id, 'conditionScript', $event)" />
                        <Field :model-value="step.actionScript ?? ''" label="Action script ID"
                            @update:model-value="setStepScript(step.id, 'actionScript', $event)" />
                        <Field v-model="step.doneWhen" label="Done when" :error="parsed.byStep[step.id]?.doneWhen" />
                    </div>
                    <div class="flex shrink-0 flex-col gap-1 self-start">
                        <Button
                            variant="icon"
                            data-move="up"
                            :aria-label="`Move step ${index + 1} up`"
                            :disabled="!canMove(steps, step.id, 'up')"
                            @click="move(step.id, 'up')"
                            ><Icon name="caret" :size="14" class="rotate-180"
                        /></Button>
                        <Button
                            variant="icon"
                            data-move="down"
                            :aria-label="`Move step ${index + 1} down`"
                            :disabled="!canMove(steps, step.id, 'down')"
                            @click="move(step.id, 'down')"
                            ><Icon name="caret" :size="14"
                        /></Button>
                        <Button variant="icon" :aria-label="`Remove step ${index + 1}`" @click="remove(step.id)"
                            ><Icon name="trash" :size="14"
                        /></Button>
                    </div>
                </li>
            </template>
        </ol>
        <div class="flex flex-wrap items-center gap-2">
            <span ref="addWrap"><Button variant="bordered" @click="add">Add a step</Button></span>
            <Button type="submit" variant="primary" :pending="form.processing">Save</Button>
            <Button variant="ghost" :href="cancelAddress">Cancel</Button>
        </div>
    </form>
</template>
