<script setup lang="ts">
import { computed } from "vue";
import Field from "@components/form/Field.vue";
import Select from "@components/form/Select.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ReceiverGroupData } from "@generated/types/core";

/**
 * Who writes a new book: an agent by its chat, with the project it brings, or a user.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    writers: ReceiverGroupData[];
    project: string | null;
    error?: string;
}>();

const writer = defineModel<string>({ required: true });

// ----------[ Computed ]----------

const choices = computed(() => props.writers.flatMap((group) => group.choices));

const options = computed(() =>
    choices.value.map(({ value, label, detail }) => ({ value, label, note: detail ?? undefined })),
);

// ----------[ Methods ]----------

function markOf(value: string) {
    return choices.value.find((choice) => choice.value === value)?.mark ?? null;
}
</script>

<template>
    <Field v-slot="{ id }" :label="translate('books.frontend.new.writer')" :error="error">
        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-2">
            <Select :id="id" v-model="writer" :options="options" size="chip" class="h-8 bg-chip">
                <template #lead="{ option }">
                    <template v-if="markOf(option.value)">
                        <DriverIcon :mark="markOf(option.value)" :size="14" />
                    </template>
                    <template v-else><Icon name="user" :size="14" class="text-text-2" /></template>
                </template>
            </Select>
            <template v-if="project">
                <span class="inline-flex min-w-0 items-center gap-2 text-body text-text-2" data-writer-project>
                    <Icon name="folder" :size="14" class="flex-none" />
                    <span class="truncate">{{ project }}</span>
                </span>
            </template>
        </div>
    </Field>
</template>
