<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import ToolkitPickList from "../list/ToolkitPickList.vue";
import ToolForm from "../tool/ToolForm.vue";
import { useNewTool } from "../../composables/useNewTool";
import { useToolkitDraft } from "../../composables/useToolkitDraft";
import { createToolkitEntryLimits } from "@generated/types/toolkits";
import type { CreateToolkitDialog } from "@generated/types/toolkits";

/**
 * A new toolkit, a copy of one or a change to one made here: its name and what goes in it, and New tool, which makes a
 * tool in the dialog's place and puts it in the toolkit. The server says with every change which commands the toolkit
 * gives and whether it can be saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: CreateToolkitDialog;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

const TITLES = {
    create: translate("toolkits.frontend.editor.create_title"),
    copy: translate("toolkits.frontend.editor.copy_title"),
    edit: translate("toolkits.frontend.editor.edit_title"),
};

const SAVE_LABELS = {
    create: translate("toolkits.frontend.editor.create"),
    copy: translate("toolkits.frontend.editor.create"),
    edit: translate("core.frontend.words.save"),
};

// ----------[ Composables ]----------

const {
    name,
    chosen,
    madePins,
    editor,
    review,
    problem,
    line: toolkitLine,
    isSaving,
    holdMade,
    save,
} = useToolkitDraft({ content: () => props.content, onSaved: () => emit("close") });

const {
    tool,
    editor: toolEditor,
    review: toolReview,
    isReady: isToolReady,
    isOpen: isToolOpen,
    isAdding,
    line: toolLine,
    isRefused: isToolRefused,
    open: openTool,
    close: closeTool,
    add: addTool,
} = useNewTool({ content: () => props.content, onMade: holdMade });

// ----------[ Computed ]----------

const mode = computed(() => props.content?.mode);
const line = computed(() => (isToolOpen.value ? toolLine.value : toolkitLine.value));
const isLineBad = computed(() => (isToolOpen.value ? isToolRefused.value : problem.value !== ""));

const title = computed(() => {
    if (isToolOpen.value) return translate("toolkits.frontend.tool.title");

    return mode.value ? TITLES[mode.value] : undefined;
});

const toolkitName = computed(() =>
    name.value.trim()
        ? translate("toolkits.frontend.tool.for", { name: name.value.trim() })
        : translate("toolkits.frontend.tool.for_new"),
);
</script>

<template>
    <OpenedDialog
        body-height="tall"
        :title="title"
        :close-label="isToolOpen ? undefined : translate('core.frontend.words.cancel')"
    >
        <template v-if="isToolOpen" #header>
            <div class="flex min-w-0 items-center gap-1.5">
                <IconButton
                    icon="back"
                    :label="translate('toolkits.frontend.tool.back_label')"
                    data-tool-back
                    @click="closeTool"
                />
                <div class="min-w-0 flex-1 leading-tight">
                    <DialogTitle>{{ title }}</DialogTitle>
                    <p class="truncate text-small text-text-3">{{ toolkitName }}</p>
                </div>
            </div>
        </template>
        <template v-if="isToolOpen && toolEditor && tool">
            <ToolForm v-model="tool" :editor="toolEditor" :review="toolReview" />
        </template>
        <template v-else-if="editor">
            <div>
                <div class="border-b border-line px-4 py-3.5">
                    <Field
                        v-model="name"
                        :label="translate('toolkits.frontend.editor.name')"
                        :hint="editor.note || undefined"
                        :maxlength="createToolkitEntryLimits.name"
                        data-toolkit-name
                        @submit="save"
                    />
                </div>
                <ToolkitPickList v-model="chosen" :picks="editor.picks" :made-pins="madePins" @new-tool="openTool" />
            </div>
        </template>
        <template #secondary>
            <p
                class="line-clamp-2 text-small"
                :class="isLineBad ? 'text-danger-text' : 'text-text-2'"
                aria-live="polite"
                data-toolkit-summary
            >
                {{ line }}
            </p>
        </template>
        <template #actions>
            <template v-if="isToolOpen">
                <GhostButton data-tool-back-button @click="closeTool">
                    {{ translate("core.frontend.words.back") }}
                </GhostButton>
                <PrimaryButton :disabled="!isToolReady" :pending="isAdding" data-tool-add @click="addTool">
                    {{ translate("toolkits.frontend.tool.add") }}
                </PrimaryButton>
            </template>
            <template v-else>
                <PrimaryButton :disabled="!review?.preview" :pending="isSaving" data-toolkit-save @click="save">
                    {{ mode && SAVE_LABELS[mode] }}
                </PrimaryButton>
            </template>
        </template>
    </OpenedDialog>
</template>
