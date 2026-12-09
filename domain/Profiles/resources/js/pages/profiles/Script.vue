<script setup lang="ts">
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { Deferred, router, usePage } from "@inertiajs/vue3";
import type { ProfileScriptPage } from "@generated/types/profiles";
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
        <template v-if="script && language">
            <ScriptEditorSection
                :key="profile"
                :script="script"
                :language="language"
                :title="title"
                :validation-form="validationForm"
                :edit-form="editForm"
                :save-form="saveForm"
                :editor-panels="editorPanels"
                :latest-test="latestTest"
                :test-runs="testRuns"
                :test-inputs="testInputs"
                :play-setup="playSetup"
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
                    <PageHeader :title="title">
                        <template #actions>
                            <SkeletonBar height="tall" width="64px" />
                            <SkeletonBar height="tall" width="56px" />
                        </template>
                    </PageHeader>
                    <div class="grid min-h-0 flex-1 md:grid-cols-[minmax(0,1fr)_min(40%,440px)]" aria-busy="true" :aria-label="texts.loading">
                        <div class="flex min-h-80 min-w-0 p-4 md:min-h-0">
                            <div class="flex min-h-0 flex-1 flex-col rounded-menu border border-border-2 bg-bg">
                                <SkeletonLines height="item" :count="12" class="flex-1 pl-10" />
                                <div class="flex flex-none items-center gap-3.5 border-t border-line bg-bg-2 px-3 py-1.5">
                                    <SkeletonBar height="argument" width="96px" class="mr-auto" />
                                    <SkeletonBar height="argument" width="48px" />
                                </div>
                            </div>
                        </div>
                        <aside class="min-h-0 min-w-0 border-l border-line bg-bg-2">
                            <div class="flex gap-4 border-b border-line px-4 py-3">
                                <SkeletonBar height="item" width="42px" />
                                <SkeletonBar height="item" width="40px" />
                                <SkeletonBar height="item" width="36px" />
                            </div>
                            <SkeletonLines height="item" :count="3" />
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
