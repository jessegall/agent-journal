<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";

const props = defineProps<{ open: boolean; title: string; name: string; url: string; maximum: number }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ name: props.name });

watch(() => props.open, (open) => {
    if (open) {
        form.name = props.name;
        form.clearErrors();
    }
});

function close(): void {
    if (!form.processing) emit("close");
}

function save(): void {
    if (form.name.trim() === "" || form.processing) return;
    form.post(props.url, { preserveScroll: true, onSuccess: () => emit("close") });
}
</script>

<template>
    <Dialog :open="open" :title="title" size="sm" initial-focus="[data-rename-field] input" @close="close">
        <Field v-model="form.name" label="Name" :maxlength="maximum" :error="form.errors.name" data-rename-field @submit="save" />
        <template #footer>
            <Button variant="bordered" :disabled="form.processing" @click="close">Cancel</Button>
            <Button variant="primary" :pending="form.processing" :disabled="form.name.trim() === ''" @click="save">Save name</Button>
        </template>
    </Dialog>
</template>
