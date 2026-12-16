<script setup lang="ts">
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import ToolkitPickList from "../list/ToolkitPickList.vue";
import type { ToolkitEditorData, ToolkitEditorReviewData } from "@/generated/types/toolkits";

/**
 * A new toolkit, a copy of one or a change to one made here: its name and what goes in it. The server says with every
 * change which commands it gives and whether it can be saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mode: "create" | "copy" | "edit";
    editor?: ToolkitEditorData;
    editorReview?: ToolkitEditorReviewData;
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

// ----------[ State ]----------

const name = ref("");
const chosen = ref<string[]>([]);
const isSaving = ref(false);
let timer: number | undefined;

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const requested = computed(() => [name.value.trim(), ...chosen.value].join(" "));
const review = computed(() => (props.editorReview?.requested === requested.value ? props.editorReview : null));
const problem = computed(() => review.value?.problem || Object.values(page.props.errors ?? {})[0] || "");

const summary = computed(() => {
    if (chosen.value.length === 0) return translate("toolkits.frontend.editor.choose");

    const commands = (props.editorReview?.commands ?? []).join(", ");

    return commands && translate("toolkits.frontend.editor.gives", { commands });
});

const saveLabel = computed(() =>
    translate(props.mode === "edit" ? "toolkits.frontend.editor.save" : "toolkits.frontend.editor.create"),
);

// ----------[ Watchers ]----------

watch(() => props.editor, fill);
watch(requested, requestReviewSoon);

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => window.clearTimeout(timer));

// ----------[ Methods ]----------

function fill(editor: ToolkitEditorData | undefined): void {
    name.value = editor?.name ?? "";
    chosen.value = [...(editor?.held ?? [])];
}

function requestReviewSoon(): void {
    window.clearTimeout(timer);
    timer = window.setTimeout(requestReview, REVIEW_DELAY);
}

function requestReview(): void {
    router.reload({
        only: ["editorReview"],
        data: { mode: props.mode, named: name.value.trim(), picks: chosen.value },
        preserveUrl: true,
        preserveErrors: false,
    });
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
        :title="TITLES[mode]"
        only="editor"
        :values="{ mode }"
        transient
        :waiting-text="translate('toolkits.frontend.editor.waiting')"
        :close-label="translate('toolkits.frontend.editor.cancel')"
        @close="emit('close')"
    >
        <template v-if="editor">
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
            <ToolkitPickList v-model="chosen" :picks="editor.picks" :held="editor.held" />
        </template>
        <template #summary>
            <p
                class="line-clamp-2 text-small"
                :class="problem ? 'text-danger' : 'text-text-2'"
                aria-live="polite"
                data-toolkit-summary
            >
                {{ problem || summary }}
            </p>
        </template>
        <template #actions>
            <PrimaryButton :disabled="!review?.preview" :pending="isSaving" data-toolkit-save @click="save">
                {{ saveLabel }}
            </PrimaryButton>
        </template>
    </ReadingDialog>
</template>
