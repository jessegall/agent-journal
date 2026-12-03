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
    saveForm: ProfileScriptPage["saveForm"];
    cleanLabel: ProfileScriptPage["cleanLabel"];
    problemsLabel: ProfileScriptPage["problemsLabel"];
    title: string;
}>();

</script>

<template>
    <ScrollPage>
        <PageHeader :title="title" />
        <div class="px-4 pb-4"><ScriptEditorPart v-bind="script" :check-form="checkForm" :save-form="saveForm"
            :clean-label="cleanLabel" :problems-label="problemsLabel" /></div>
    </ScrollPage>
</template>
