<script setup lang="ts">
import Button from "@components/button/Button.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import Dialog from "@components/dialog/Dialog.vue";
import ChoiceList from "./ChoiceList.vue";
import type { ScriptTemplateChoice, ScriptTemplateChoices } from "@generated/types/core";
import type { TemplateInsertion } from "@generated/types/core";
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref } from "vue";

const props = defineProps<{
    choices?: ScriptTemplateChoices;
    texts: Record<string, string>;
    busy: boolean;
    error: string;
}>();
const emit = defineEmits<{ close: []; insert: [template: string, insertion: TemplateInsertion] }>();
const search = ref("");
const selected = ref<string | null>(null);
const loading = ref(false);
const sections = computed(() => [
    { label: props.texts.savedTemplates, options: (props.choices?.saved ?? []).map(optionOf) },
    { label: props.texts.builtInTemplates, options: (props.choices?.examples ?? []).map(optionOf) },
]);

function optionOf(entry: ScriptTemplateChoice) {
    return { value: entry.key, label: entry.name, detail: entry.description };
}

function read(page = 1): void {
    loading.value = true;
    selected.value = null;
    router.reload({
        only: ["templates"],
        data: { template_search: search.value, template_page: page },
        preserveErrors: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function searchFor(words: string): void {
    search.value = words;
    read();
}

onMounted(() => read());
</script>

<template>
    <Dialog open :title="texts.loadTemplate" size="lg" @close="emit('close')">
        <div class="space-y-3 p-4">
            <template v-if="error">
                <p class="text-small text-tone-danger" role="alert">{{ error }}</p>
            </template>
            <template v-if="loading && !choices">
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
            <template v-if="choices && (choices.page > 1 || choices.hasMore)">
                <div class="flex justify-between">
                    <Button
                        variant="bordered"
                        :disabled="loading || choices.page === 1"
                        @click="read(choices.page - 1)"
                        >{{ texts.previousTemplates }}</Button
                    >
                    <Button
                        variant="bordered"
                        :disabled="loading || !choices.hasMore"
                        @click="read(choices.page + 1)"
                        >{{ texts.nextTemplates }}</Button
                    >
                </div>
            </template>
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
