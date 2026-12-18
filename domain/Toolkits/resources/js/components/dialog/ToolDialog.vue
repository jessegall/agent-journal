<script setup lang="ts">
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import { translate } from "@shared/translate";
import ToolForm from "../tool/ToolForm.vue";
import { emptyTool, reviewOf, toolValues, type ToolDraft } from "../../composables/toolDraft";
import type { ToolEditorData } from "@/generated/types/toolkits";

/**
 * A new tool on its own: its form, the line that says what it gives or what to do first, Cancel and Create. The tool
 * then shows on the Tools tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    toolEditor?: ToolEditorData;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const draft = ref<ToolDraft | null>(null);
const isSaving = ref(false);

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const review = computed(() => (props.toolEditor && draft.value ? reviewOf(draft.value, props.toolEditor) : null));
const refusal = computed(() => Object.values(page.props.errors ?? {})[0] ?? "");
const line = computed(() => refusal.value || review.value?.line || "");
const isBad = computed(() => refusal.value !== "" || review.value?.hasErrors === true);

// ----------[ Watchers ]----------

watch(() => props.toolEditor, start, { immediate: true });

// ----------[ Methods ]----------

function start(editor: ToolEditorData | undefined): void {
    if (editor && draft.value === null) draft.value = emptyTool(editor);
}

function save(): void {
    if (!props.toolEditor || !draft.value || !review.value?.isReady) return;

    const toolsHref = props.toolEditor.toolsHref;

    useForm(toolValues(draft.value)).post(props.toolEditor.saveHref, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (isSaving.value = true),
        onSuccess: () => showTools(toolsHref),
        onFinish: () => (isSaving.value = false),
    });
}

function showTools(toolsHref: string): void {
    emit("close");
    router.visit(toolsHref);
}
</script>

<template>
    <ReadingDialog
        :title="translate('toolkits.frontend.tool.title')"
        only="toolEditor"
        transient
        :waiting-text="translate('toolkits.frontend.tool.waiting')"
        :close-label="translate('toolkits.frontend.tool.cancel')"
        @close="emit('close')"
    >
        <template v-if="toolEditor && draft">
            <ToolForm v-model="draft" :editor="toolEditor" />
        </template>
        <template #summary>
            <p
                class="line-clamp-2 text-small"
                :class="isBad ? 'text-danger' : 'text-text-2'"
                aria-live="polite"
                data-tool-summary
            >
                {{ line }}
            </p>
        </template>
        <template #actions>
            <PrimaryButton :disabled="!review?.isReady" :pending="isSaving" data-tool-save @click="save">
                {{ translate("toolkits.frontend.tool.create") }}
            </PrimaryButton>
        </template>
    </ReadingDialog>
</template>
