<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import ScrollPage from "@components/reader/ScrollPage.vue";
import type { ProfileScriptPage } from "@shared/CoreTypes";
import ScriptEditorPart from "./partials/ScriptEditorPart.vue";

/**
 * One profile's script: the editor that highlights, completes, checks and saves its draft.
 */
defineProps<{
    profile: ProfileScriptPage["profile"];
    script: NonNullable<ProfileScriptPage["script"]>;
    checkForm: ProfileScriptPage["checkForm"];
    editForm: ProfileScriptPage["editForm"];
    editorPanel?: ProfileScriptPage["editorPanel"];
    testForm: ProfileScriptPage["testForm"];
    tests: ProfileScriptPage["tests"];
    saveForm: ProfileScriptPage["saveForm"];
    cleanLabel: ProfileScriptPage["cleanLabel"];
    problemsLabel: ProfileScriptPage["problemsLabel"];
    title: string;
}>();

</script>

<template>
    <ScrollPage>
        <PageHeader :title="title" />
        <div class="px-4 pb-4"><ScriptEditorPart v-bind="script" :check-form="checkForm" :edit-form="editForm" :save-form="saveForm"
            :editor-panel="editorPanel" :tests="tests" :test-form="testForm" :clean-label="cleanLabel" :problems-label="problemsLabel" /></div>
    </ScrollPage>
</template>
