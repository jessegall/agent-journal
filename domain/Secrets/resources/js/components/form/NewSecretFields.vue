<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import { store } from "@generated/routes/secrets";
import type { SecretChoiceData } from "@generated/types/secrets";
import { translate } from "@shared/translate";

/**
 * The name and the value of a new secret, saved without leaving the page. A key found in a message is its value already.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    foundKey: string | null;
}>();

const emit = defineEmits<{
    saved: [secret: SecretChoiceData];
    cancel: [];
}>();

// ----------[ State ]----------

const form = useForm({
    name: "",
    value: "",
}).dontRemember("value");

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Methods ]----------

function save(): void {
    if (form.processing) return;

    form.transform((typed) => ({ name: typed.name, value: props.foundKey ?? typed.value })).post(store().url, {
        only: ["secretChoices", "composer"],
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => emit("saved", { name: form.name.trim(), token: page.flash.secretToken as string }),
        onFinish: () => form.reset("value"),
    });
}
</script>

<template>
    <div class="flex flex-col gap-3 p-3" data-new-secret-fields @keydown.enter.prevent="save">
        <Field
            v-model="form.name"
            :label="translate('secrets.frontend.form.name')"
            :error="form.errors.name"
            autofocus
        />
        <template v-if="!foundKey">
            <Field
                v-model="form.value"
                secret
                autocomplete="new-password"
                :label="translate('secrets.frontend.form.value')"
                :error="form.errors.value"
            />
        </template>
        <div class="flex justify-end gap-2">
            <GhostButton @click="emit('cancel')">{{ translate("secrets.frontend.form.cancel") }}</GhostButton>
            <PrimaryButton :pending="form.processing" data-save-secret @click="save">
                {{ translate("secrets.frontend.form.save") }}
            </PrimaryButton>
        </div>
    </div>
</template>
