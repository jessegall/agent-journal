<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import FieldError from "@components/form/FieldError.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Select from "@components/form/Select.vue";
import type { CreationFormData } from "@/generated/types/core";

/**
 * The dialog of a new record: the fields its form names, with the form's own texts, posted to the form's address. It
 * closes when the post is accepted; a refusal shows under the field it names. Mount it when it opens, so it starts empty.
 */
const props = defineProps<{ form: CreationFormData }>();
const emit = defineEmits<{ close: [] }>();

const values = useForm(Object.fromEntries(props.form.fields.map((field) => [field.name, ""])));

function send(): void {
    values.post(props.form.url, { preserveScroll: true, onSuccess: () => emit("close") });
}
</script>

<template>
    <Dialog :open="true" :title="form.title" @close="emit('close')">
        <form class="flex flex-col gap-3" data-creation-form @submit.prevent="send">
            <template v-for="field in form.fields" :key="field.name">
                <template v-if="field.type === 'choice'">
                    <div class="flex flex-col gap-1.5" :data-creation-field="field.name">
                        <FieldLabel :for="`creation-${field.name}`">{{ field.label }}</FieldLabel>
                        <Select
                            :id="`creation-${field.name}`"
                            v-model="values[field.name]"
                            :options="field.options"
                            :placeholder="field.placeholder"
                        />
                        <template v-if="values.errors[field.name]">
                            <FieldError>{{ values.errors[field.name] }}</FieldError>
                        </template>
                    </div>
                </template>
                <template v-else>
                    <Field
                        v-model="values[field.name]"
                        :label="field.label"
                        :multiline="field.type === 'multiline'"
                        :error="values.errors[field.name]"
                        :placeholder="field.placeholder"
                        :data-creation-field="field.name"
                        @submit="send"
                    />
                </template>
            </template>
        </form>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">{{ form.cancel }}</Button>
            <Button variant="primary" :pending="values.processing" data-creation-send @click="send">{{
                form.submit
            }}</Button>
        </template>
    </Dialog>
</template>
