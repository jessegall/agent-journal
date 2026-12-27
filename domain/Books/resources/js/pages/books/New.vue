<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onMounted, useTemplateRef, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import { translate } from "@shared/translate";
import { createBookLimits } from "@generated/types/books";
import type { BookNewPage, BookType } from "@generated/types/books";
import BookTypeField from "../../components/BookTypeField.vue";
import NewBookChapters from "../../components/NewBookChapters.vue";
import NewBookProject from "../../components/NewBookProject.vue";
import NewBookWriter from "../../components/NewBookWriter.vue";
import { useWriterProject } from "../../composables/useWriterProject";

/**
 * The page a book is made on: its title, what it is about, who writes it and the chapters it starts with. A user who
 * writes it chooses its project; an agent brings its own.
 */

// ----------[ Setup ]----------

const props = defineProps<BookNewPage>();

// ----------[ State ]----------

const titleField = useTemplateRef<InstanceType<typeof Input>>("titleField");

const form = useForm({
    title: "",
    summary: "",
    project: "",
    writer: props.newBook.writer,
    type: props.newBook.type,
    chapters: chaptersOf(props.newBook.type),
});

// ----------[ Composables ]----------

const { answeredFor } = useWriterProject(
    () => form.writer,
    () => isWrittenByAgent.value,
);

// ----------[ Computed ]----------

const isWrittenByAgent = computed(() =>
    props.newBook.writers.some(({ choices }) => choices.some(({ value, isAgent }) => isAgent && value === form.writer)),
);

const writerProject = computed(() => (answeredFor.value === form.writer ? (props.writerProject ?? null) : null));
const canCreate = computed(() => form.title.trim() !== "" && !form.processing);

// ----------[ Watchers ]----------

watch(
    () => form.type,
    (type) => (form.chapters = chaptersOf(type)),
);

// ----------[ Lifecycle ]----------

onMounted(() => titleField.value?.focus());

// ----------[ Methods ]----------

function chaptersOf(type: BookType): string[] {
    return [...(props.newBook.types.find((offered) => offered.type === type)?.chapters ?? [])];
}

function create(): void {
    if (!canCreate.value) return;

    form.transform((values) => ({ ...values, chapters: values.chapters.filter((title) => title.trim() !== "") })).post(
        props.newBook.createHref,
    );
}
</script>

<template>
    <form class="@container flex h-full min-h-0 flex-1 flex-col" data-new-book @submit.prevent="create">
        <PageBar class="gap-1 pr-3 pl-4 text-body">
            <PagesButton />
            <Breadcrumbs :steps="breadcrumbs" :title="translate('books.frontend.new.title')">
                <span class="block truncate font-medium">{{ translate("books.frontend.new.title") }}</span>
            </Breadcrumbs>
            <span class="flex-1" />
            <PrimaryButton type="submit" :disabled="!canCreate" :pending="form.processing" data-create-book>
                {{ translate("books.frontend.new.create") }}
            </PrimaryButton>
        </PageBar>
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div
                class="@container mx-auto flex w-full max-w-170 flex-col gap-6 pt-9 pb-12 @max-[720px]:px-4 @max-[720px]:pt-5"
            >
                <Field
                    v-slot="{ id, invalid }"
                    :label="translate('books.frontend.new.title_field')"
                    :error="form.errors.title"
                >
                    <Input
                        :id="id"
                        ref="titleField"
                        v-model="form.title"
                        :invalid="invalid"
                        :placeholder="translate('books.frontend.new.untitled')"
                        :maxlength="createBookLimits.title"
                        class="h-11 rounded-card px-3.5 text-title font-semibold"
                    />
                </Field>
                <Field
                    v-slot="{ id, invalid }"
                    :label="translate('books.frontend.new.about')"
                    :error="form.errors.summary"
                >
                    <Textarea
                        :id="id"
                        v-model="form.summary"
                        :invalid="invalid"
                        :placeholder="translate('books.frontend.new.about_placeholder')"
                        :maxlength="createBookLimits.summary"
                        class="min-h-23 rounded-card px-3.5 py-3 text-empty"
                    />
                </Field>
                <div class="flex flex-wrap gap-7">
                    <NewBookWriter
                        v-model="form.writer"
                        :writers="newBook.writers"
                        :project="writerProject"
                        :error="form.errors.writer"
                    />
                    <template v-if="!isWrittenByAgent">
                        <NewBookProject v-model="form.project" :projects="newBook.projects" />
                    </template>
                </div>
                <div class="flex flex-col">
                    <FieldLabel>{{ translate("books.frontend.new.start_from") }}</FieldLabel>
                    <BookTypeField v-model="form.type" :types="newBook.types" />
                </div>
                <div class="flex flex-col">
                    <FieldLabel>{{ translate("books.frontend.new.chapters") }}</FieldLabel>
                    <NewBookChapters v-model="form.chapters" />
                </div>
            </div>
        </div>
    </form>
</template>
