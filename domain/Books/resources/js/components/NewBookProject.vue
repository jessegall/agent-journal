<script setup lang="ts">
import { computed } from "vue";
import Field from "@components/form/Field.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { CreationOptionData } from "@generated/types/core";

/**
 * The project a new book is about, or none.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    projects: CreationOptionData[];
}>();

const project = defineModel<string>({ required: true });

// ----------[ Computed ]----------

const options = computed(() => [
    { value: "", label: translate("books.frontend.new.no_project") },
    ...props.projects.map(({ value, label }) => ({ value, label })),
]);
</script>

<template>
    <Field v-slot="{ id }" :label="translate('books.frontend.new.project')">
        <Select :id="id" v-model="project" :options="options" size="chip" class="h-8 bg-chip">
            <template #lead><Icon name="folder" :size="14" class="text-text-2" /></template>
        </Select>
    </Field>
</template>
