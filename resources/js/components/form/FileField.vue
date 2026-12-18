<script setup lang="ts">
import Field from "@components/form/Field.vue";

/**
 * A field that takes one or more files from the user's machine, of the types it accepts.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    accepted?: string;
    hint?: string | null;
    error?: string;
}>();

const value = defineModel<File[]>({ required: true });

// ----------[ Methods ]----------

function take(event: Event): void {
    const input = event.target as HTMLInputElement;

    value.value = Array.from(input.files ?? []);
}
</script>

<template>
    <Field :label="label" :hint="hint" :error="error">
        <template #default="{ id, describedBy }">
            <input
                :id="id"
                type="file"
                multiple
                class="input py-1.5 text-field"
                :accept="accepted"
                :aria-describedby="describedBy"
                data-file-field
                @change="take"
            />
        </template>
    </Field>
</template>
