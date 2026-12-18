<script setup lang="ts">
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import ToolkitPickList from "../list/ToolkitPickList.vue";
import ToolForm from "../tool/ToolForm.vue";
import { emptyTool, reviewOf, toolValues, type ToolDraft } from "../../composables/toolDraft";
import type { ToolEditorData, ToolkitEditorData, ToolkitEditorReviewData } from "@/generated/types/toolkits";

/**
 * A new toolkit, a copy of one or a change to one made here: its name and what goes in it, and New tool, which makes a
 * tool in the dialog's place and puts it in the toolkit. The server says with every change which commands the toolkit
 * gives and whether it can be saved.
 */

// ----------[ Types ]----------

type Step = "toolkit" | "tool";

type MadeTool = {
    name: string;
    knownPins: string[];
};

// ----------[ Setup ]----------

const props = defineProps<{
    mode: "create" | "copy" | "edit";
    editor?: ToolkitEditorData;
    editorReview?: ToolkitEditorReviewData;
    toolEditor?: ToolEditorData;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

const REVIEW_DELAY = 250;

const TITLES = {
    create: translate("toolkits.frontend.editor.create_title"),
    copy: translate("toolkits.frontend.editor.copy_title"),
    edit: translate("toolkits.frontend.editor.edit_title"),
};

const SAVE_LABELS = {
    create: translate("toolkits.frontend.editor.create"),
    copy: translate("toolkits.frontend.editor.create"),
    edit: translate("toolkits.frontend.editor.save"),
};

// ----------[ State ]----------

const name = ref("");
const chosen = ref<string[]>([]);
const step = ref<Step>("toolkit");
const tool = ref<ToolDraft | null>(null);
const madePins = ref<string[]>([]);
const madeTool = ref<MadeTool | null>(null);
const revision = ref(0);
const isSaving = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const requested = computed(() => [name.value.trim(), ...chosen.value].join(" "));
const review = computed(() => (props.editorReview?.requested === requested.value ? props.editorReview : null));
const refusal = computed(() => Object.values(page.props.errors ?? {})[0] ?? "");
const problem = computed(() => review.value?.problem || refusal.value);
const isToolStep = computed(() => step.value === "tool");
const title = computed(() => (isToolStep.value ? translate("toolkits.frontend.tool.title") : TITLES[props.mode]));
const toolReview = computed(() => (props.toolEditor && tool.value ? reviewOf(tool.value, props.toolEditor) : null));

const toolkitName = computed(() =>
    name.value.trim()
        ? translate("toolkits.frontend.tool.for", { name: name.value.trim() })
        : translate("toolkits.frontend.tool.for_new"),
);

const summary = computed(() => {
    if (chosen.value.length === 0) return translate("toolkits.frontend.editor.choose");

    const commands = (props.editorReview?.commands ?? []).join(", ");

    return commands && translate("toolkits.frontend.editor.gives", { commands });
});

const line = computed(() => {
    if (isToolStep.value) return refusal.value || toolReview.value?.line || "";

    return problem.value || summary.value;
});

const isLineBad = computed(() => {
    if (isToolStep.value) return refusal.value !== "" || toolReview.value?.hasErrors === true;

    return problem.value !== "";
});

// ----------[ Watchers ]----------

watch(() => props.editor, fill, { once: true });
watch(() => props.editor, takeMadeTool);
watch(requested, requestReviewSoon);

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearTimeout(timer));

// ----------[ Methods ]----------

function fill(editor: ToolkitEditorData | undefined): void {
    name.value = editor?.name ?? "";
    chosen.value = [...(editor?.held ?? [])];
}

function requestReviewSoon(): void {
    clearTimeout(timer);
    timer = setTimeout(requestReview, REVIEW_DELAY);
}

function requestReview(): void {
    router.reload({
        only: ["editorReview"],
        data: { mode: props.mode, named: name.value.trim(), picks: chosen.value },
        preserveUrl: true,
        preserveErrors: false,
    });
}

function openTool(): void {
    if (props.toolEditor) tool.value = emptyTool(props.toolEditor);

    step.value = "tool";
}

function backToToolkit(): void {
    step.value = "toolkit";
}

function addTool(): void {
    if (!props.toolEditor || !props.editor || !tool.value || !toolReview.value?.isReady) return;

    const made = { name: tool.value.name.trim(), knownPins: props.editor.picks.map((pick) => pick.pin) };

    useForm(toolValues(tool.value)).post(props.toolEditor.saveHref, {
        only: ["toolEditor"],
        preserveScroll: true,
        preserveState: true,
        onStart: () => (isSaving.value = true),
        onSuccess: () => readMadeTool(made),
        onFinish: () => (isSaving.value = false),
    });
}

function readMadeTool(made: MadeTool): void {
    madeTool.value = made;
    step.value = "toolkit";
    revision.value++;
}

function takeMadeTool(editor: ToolkitEditorData | undefined): void {
    const made = madeTool.value;
    const pick = editor?.picks.find((found) => found.isTool && found.name === made?.name && isNewPin(found.pin));

    if (!pick) return;

    chosen.value = [...chosen.value, pick.pin];
    madePins.value = [...madePins.value, pick.pin];
    madeTool.value = null;
}

function isNewPin(pin: string): boolean {
    return madeTool.value !== null && !madeTool.value.knownPins.includes(pin);
}

function save(): void {
    if (!props.editor || !review.value?.preview) return;

    const values = {
        name: name.value.trim(),
        version: props.editor.version,
        contents: chosen.value,
        preview: review.value.preview,
    };

    useForm(values).post(props.editor.saveHref, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (isSaving.value = true),
        onSuccess: () => emit("close"),
        onFinish: () => (isSaving.value = false),
    });
}
</script>

<template>
    <ReadingDialog
        :title="title"
        :only="['editor', 'toolEditor']"
        :values="{ mode }"
        :revision="revision"
        transient
        :waiting-text="translate('toolkits.frontend.editor.waiting')"
        :close-label="isToolStep ? undefined : translate('toolkits.frontend.editor.cancel')"
        @close="emit('close')"
    >
        <template v-if="isToolStep" #header>
            <div class="flex min-w-0 items-center gap-1.5">
                <IconButton
                    icon="back"
                    :label="translate('toolkits.frontend.tool.back_label')"
                    data-tool-back
                    @click="backToToolkit"
                />
                <div class="min-w-0 flex-1 leading-tight">
                    <DialogTitle>{{ title }}</DialogTitle>
                    <p class="truncate text-small text-text-3">{{ toolkitName }}</p>
                </div>
            </div>
        </template>
        <template v-if="isToolStep && toolEditor && tool">
            <ToolForm v-model="tool" :editor="toolEditor" />
        </template>
        <template v-else-if="editor">
            <div class="bg-bg">
                <div class="border-b border-line px-4 py-3.5">
                    <Field
                        v-model="name"
                        :label="translate('toolkits.frontend.editor.name')"
                        :hint="editor.note || undefined"
                        :maxlength="120"
                        data-toolkit-name
                        @submit="save"
                    />
                </div>
                <ToolkitPickList v-model="chosen" :picks="editor.picks" :made-pins="madePins" @new-tool="openTool" />
            </div>
        </template>
        <template #summary>
            <p
                class="line-clamp-2 text-small"
                :class="isLineBad ? 'text-danger' : 'text-text-2'"
                aria-live="polite"
                data-toolkit-summary
            >
                {{ line }}
            </p>
        </template>
        <template #actions>
            <template v-if="isToolStep">
                <GhostButton data-tool-back-button @click="backToToolkit">
                    {{ translate("toolkits.frontend.tool.back") }}
                </GhostButton>
                <PrimaryButton :disabled="!toolReview?.isReady" :pending="isSaving" data-tool-add @click="addTool">
                    {{ translate("toolkits.frontend.tool.add") }}
                </PrimaryButton>
            </template>
            <template v-else>
                <PrimaryButton :disabled="!review?.preview" :pending="isSaving" data-toolkit-save @click="save">
                    {{ SAVE_LABELS[mode] }}
                </PrimaryButton>
            </template>
        </template>
    </ReadingDialog>
</template>
