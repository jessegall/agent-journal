<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";

/**
 * The name of an account in its settings, saved with Enter or on leaving the field; an empty name brings back the old one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name: string;
    href: string;
}>();

// ----------[ State ]----------

const form = useForm({
    label: props.name,
});

// ----------[ Methods ]----------

function save(): void {
    const label = form.label.trim();

    if (form.processing || label === props.name) return;

    if (label === "") {
        form.label = props.name;

        return;
    }

    form.post(props.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <form @submit.prevent="save" @focusout="save">
        <Field
            v-model="form.label"
            :label="translate('agents.frontend.account_name.label')"
            :error="form.errors.label"
            autocomplete="off"
        />
    </form>
</template>
