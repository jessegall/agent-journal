<script setup lang="ts">
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { Deferred, router, usePage } from "@inertiajs/vue3";
import type { ProfileScriptPage } from "@shared/CoreTypes";
import { computed, shallowRef, watch } from "vue";
import ScriptEditorSection from "./partials/ScriptEditorSection.vue";

const props = defineProps<ProfileScriptPage & { title: string }>();
const page = usePage();
const script = shallowRef(props.script);
const readFailed = computed(() => page.rescuedProps?.includes("script") === true);

watch([() => props.profile, () => props.script], ([profile, received], [previous]) => {
    if (received !== undefined || profile !== previous) script.value = received;
});

function readScript(): void {
    router.reload({ only: ["script"], preserveErrors: true });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col overflow-auto bg-bg">
        <template v-if="script">
            <ScriptEditorSection
                :key="profile"
                :script="script"
                :title="title"
                :check-form="checkForm"
                :edit-form="editForm"
                :save-form="saveForm"
                :editor-panel="editorPanel"
                :editor-panel-label="editorPanelLabel"
                :tests="tests"
                :examples="examples"
                :templates="templates"
                :save-template-form="saveTemplateForm"
                :load-template-form="loadTemplateForm"
                :test-form="testForm"
                :texts="texts"
                :read-failed="readFailed"
                @retry-read="readScript"
            />
        </template>
        <template v-else>
            <Deferred data="script">
                <template #fallback>
                    <PageHeader :title="title" />
                    <div class="grid min-h-0 flex-1 md:grid-cols-[minmax(0,1fr)_min(40%,440px)]">
                        <div class="m-4 rounded-menu border border-border-2 px-10">
                            <SkeletonLines :count="8" :label="texts.loading" />
                        </div>
                        <aside class="border-l border-line bg-bg-2 p-4">
                            <SkeletonLines :count="3" />
                        </aside>
                    </div>
                </template>
                <template #rescue>
                    <PageHeader :title="title" />
                    <div class="flex flex-1 items-center justify-center">
                        <EmptyState :title="texts.readError" :text="texts.readErrorDetail" icon="info">
                            <Button variant="primary" @click="readScript">{{ texts.retry }}</Button>
                        </EmptyState>
                    </div>
                </template>
            </Deferred>
        </template>
    </div>
</template>
