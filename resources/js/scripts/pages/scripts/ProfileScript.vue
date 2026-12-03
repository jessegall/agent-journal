<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import PageHeader from "@library/PageHeader";
import ScrollPage from "@library/ScrollPage";
import type { ProfileScriptPage } from "@library/CoreTypes";
import ScriptEditorPart from "./ScriptEditorPart.vue";

/**
 * One profile's script: the editor that highlights, completes, checks and saves its draft.
 */
const props = defineProps<{
    profile: ProfileScriptPage["profile"];
    script: NonNullable<ProfileScriptPage["script"]>;
}>();

setLayoutProps({ title: `Script of ${props.profile}` });
</script>

<template>
    <ScrollPage>
        <PageHeader :title="`Script of ${script.draft.profile}`" />
        <div class="px-4 pb-4"><ScriptEditorPart v-bind="script" /></div>
    </ScrollPage>
</template>
