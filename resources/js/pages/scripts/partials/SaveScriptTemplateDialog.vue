<script setup lang="ts">
import Field from "@components/form/Field.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import type { FormData } from "@shared/CoreTypes";
import { useForm } from "@inertiajs/vue3";

const props = defineProps<{
    action: FormData;
    nameLabel: string;
    descriptionLabel: string;
    source: string;
    commands: Record<string, object>;
}>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ name: "", description: "", source: "" });
let request = { name: "", description: "", key: "" };

function save(): void {
    if (request.name !== form.name || request.description !== form.description) {
        request = { name: form.name, description: form.description, key: crypto.randomUUID() };
    }

    form.transform((fields) => ({ ...fields, source: props.source, commands: props.commands })).post(props.action.url, {
        headers: { "Idempotency-Key": request.key },
        preserveState: true,
        preserveScroll: true,
        only: ["errors"],
        onSuccess: () => {
            form.reset();
            emit("close");
        },
    });
}
</script>

<template>
    <Dialog open :title="action.title" @close="emit('close')">
        <form class="flex flex-col gap-3 p-4" @submit.prevent="save">
            <Field v-model="form.name" :label="nameLabel" :error="form.errors.name" required />
            <Field v-model="form.description" :label="descriptionLabel" :error="form.errors.description" multiline required />
            <template v-if="form.errors.source">
                <p class="text-small text-tone-danger" role="alert">{{ form.errors.source }}</p>
            </template>
            <Button type="submit" variant="primary" :pending="form.processing">{{ action.sendLabel }}</Button>
        </form>
    </Dialog>
</template>
