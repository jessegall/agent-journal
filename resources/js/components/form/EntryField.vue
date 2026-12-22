<script setup lang="ts">
import { ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * A field that holds any number of entries, each with the same few inputs: one button adds an entry and one beside each
 * removes it. While there is none, the placeholder says what that means.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    columns: readonly { name: string; label: string; placeholder: string | null }[];
    addLabel: string | null;
    placeholder?: string;
    hint?: string | null;
    error?: string;
}>();

const entries = defineModel<Record<string, string>[]>({ default: () => [] });

// ----------[ State ]----------

let lastKey = 0;
const keys = ref<number[]>(entries.value.map(() => ++lastKey));

// ----------[ Watchers ]----------

watch(() => entries.value.length, keepKeyPerEntry);

// ----------[ Methods ]----------

function add(): void {
    keys.value = [...keys.value, ++lastKey];
    entries.value = [...entries.value, Object.fromEntries(props.columns.map((column) => [column.name, ""]))];
}

function remove(position: number): void {
    keys.value = keys.value.filter((_, index) => index !== position);
    entries.value = entries.value.filter((_, index) => index !== position);
}

/**
 * Gives each entry a key it keeps while others come and go, also when the entries change from outside.
 */
function keepKeyPerEntry(count: number): void {
    keys.value = [...keys.value.slice(0, count), ...Array.from({ length: count - keys.value.length }, () => ++lastKey)];
}

function write(position: number, name: string, value: string): void {
    entries.value = entries.value.map((entry, index) => (index === position ? { ...entry, [name]: value } : entry));
}
</script>

<template>
    <Field v-slot="{ id, describedBy }" :label="label" :hint="hint" :error="error">
        <div :id="id" role="group" :aria-label="label" :aria-describedby="describedBy" class="flex flex-col gap-2">
            <template v-if="entries.length === 0 && placeholder">
                <p class="text-small text-text-3" data-entry-none>{{ placeholder }}</p>
            </template>
            <template v-for="(entry, index) in entries" :key="keys[index]">
                <div class="flex items-center gap-2" data-entry>
                    <template v-for="column in columns" :key="column.name">
                        <Input
                            :model-value="entry[column.name]"
                            :aria-label="`${column.label} ${index + 1}`"
                            :placeholder="column.placeholder ?? undefined"
                            class="min-w-0 flex-1 last-of-type:flex-2"
                            :data-entry-column="column.name"
                            @update:model-value="write(index, column.name, $event)"
                        />
                    </template>
                    <IconButton
                        icon="close"
                        :label="translate('core.frontend.form.entry_field.remove', { value: index + 1 })"
                        data-entry-remove
                        @click="remove(index)"
                    />
                </div>
            </template>
            <div>
                <SecondaryButton size="small" data-entry-add @click="add">{{ addLabel }}</SecondaryButton>
            </div>
        </div>
    </Field>
</template>
