<script setup lang="ts">
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import { translate } from "@shared/translate";
import ToolForm from "../tool/ToolForm.vue";
import { emptyTool, reviewOf, toolValues, type ToolDraft } from "../../composables/toolDraft";
import type { ToolEditorData } from "@generated/types/toolkits";

/**
 * A new tool on its own: its form, the line that says what it gives or what to do first, Cancel and Create. The tool
 * then shows on the Tools tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: ToolEditorData;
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

const review = computed(() => (props.content && draft.value ? reviewOf(draft.value, props.content) : null));
const refusal = computed(() => Object.values(page.props.errors ?? {})[0] ?? "");
const line = computed(() => refusal.value || review.value?.line || "");
const isBad = computed(() => refusal.value !== "" || review.value?.hasErrors === true);

// ----------[ Watchers ]----------

watch(() => props.content, start, { immediate: true });

// ----------[ Methods ]----------

function start(editor: ToolEditorData | undefined): void {
    if (editor && draft.value === null) draft.value = emptyTool(editor);
}

function save(): void {
    if (!props.content || !draft.value || !review.value?.isReady) return;

    const toolsHref = props.content.toolsHref;

    useForm(toolValues(draft.value)).post(props.content.saveHref, {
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
    <OpenedDialog
        body-height="tall"
        :title="translate('toolkits.frontend.tool.title')"
        :close-label="translate('toolkits.frontend.tool.cancel')"
    >
        <template v-if="content && draft">
            <ToolForm v-model="draft" :editor="content" />
        </template>
        <template #secondary>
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
    </OpenedDialog>
</template>
