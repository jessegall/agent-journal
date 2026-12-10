<script setup lang="ts">
import Button from "@components/button/Button.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import Dialog from "@components/dialog/Dialog.vue";
import ChoiceList from "./ChoiceList.vue";
import PagerStep from "@components/list/PagerStep.vue";
import type { SavedTemplatesData, ScriptTemplateChoice } from "@generated/types/scripts";
import type { TemplateInsertion } from "@generated/types/scripts";
import { router, useProp } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch, watchEffect } from "vue";

const props = defineProps<{
    texts: Record<string, string>;
    busy: boolean;
    error: string;
}>();
const emit = defineEmits<{ close: []; insert: [template: string, insertion: TemplateInsertion] }>();
const { value: saved } = useProp<SavedTemplatesData | undefined>("savedTemplates");
const { value: examples } = useProp<ScriptTemplateChoice[] | undefined>("templateExamples");
const selected = ref<string | null>(null);
const loading = ref(false);
const sections = computed(() => [
    { label: props.texts.savedTemplates, options: (saved.value?.saved.data ?? []).map(optionOf) },
    { label: props.texts.builtInTemplates, options: (examples.value ?? []).map(optionOf) },
]);

function optionOf(entry: ScriptTemplateChoice) {
    return { value: entry.key, label: entry.name, detail: entry.description };
}

function searchFor(words: string): void {
    loading.value = true;
    router.reload({
        only: ["savedTemplates", "templateExamples"],
        data: { template_search: words, template_page: 1 },
        preserveErrors: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

watch(
    () => JSON.stringify([saved.value?.search, saved.value?.saved.meta.current_page]),
    () => {
        selected.value = null;
    },
);

watchEffect(() => {
    const choices = [...(saved.value?.saved.data ?? []), ...(examples.value ?? [])];
    if (!choices.some((choice) => choice.key === selected.value)) selected.value = null;
});

onMounted(() => searchFor(""));
</script>

<template>
    <Dialog open :title="texts.loadTemplate" size="lg" @close="emit('close')">
        <div class="space-y-3 p-4">
            <template v-if="error">
                <p class="text-small text-tone-danger" role="alert">{{ error }}</p>
            </template>
            <template v-if="loading && !saved">
                <SkeletonBar height="tall" />
                <ListSkeleton variant="two" lead :label="texts.loadingTemplates" />
            </template>
            <template v-else>
                <ChoiceList
                    v-model="selected"
                    :label="texts.loadTemplate"
                    :sections="sections"
                    :search-label="texts.templateSearch"
                    :searches-itself="false"
                    :empty-text="texts.noTemplates"
                    @search="searchFor"
                />
            </template>
            <div v-if="saved" class="flex justify-between">
                <PagerStep
                    v-if="saved.saved.meta.prev_page_url"
                    :href="saved.saved.meta.prev_page_url"
                    :only="['savedTemplates']"
                    preserve-state
                    preserve-errors
                >{{ texts.previousTemplates }}</PagerStep>
                <PagerStep
                    v-if="saved.saved.meta.next_page_url"
                    :href="saved.saved.meta.next_page_url"
                    :only="['savedTemplates']"
                    preserve-state
                    preserve-errors
                >{{ texts.nextTemplates }}</PagerStep>
            </div>
        </div>
        <template #footer>
            <Button
                variant="bordered"
                :disabled="!selected || busy"
                @click="selected && emit('insert', selected, 'append')"
                >{{ texts.appendTemplate }}</Button
            >
            <Button
                variant="primary"
                :disabled="!selected || busy"
                @click="selected && emit('insert', selected, 'replace')"
                >{{ texts.replaceTemplate }}</Button
            >
        </template>
    </Dialog>
</template>
