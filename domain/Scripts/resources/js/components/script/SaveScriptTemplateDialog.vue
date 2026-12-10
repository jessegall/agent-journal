<script setup lang="ts">
import Field from "@components/form/Field.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import type { RequestPayload } from "@inertiajs/core";
import type { FormData } from "@shared/CoreTypes";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { ref } from "vue";

const props = defineProps<{
    action: FormData;
    nameLabel: string;
    descriptionLabel: string;
    source: string;
    commands: Record<string, object>;
}>();
const emit = defineEmits<{ close: [] }>();
const keyed = useKeyedForm();
const name = ref("");
const description = ref("");

function save(): void {
    if (keyed.uncertain.value !== undefined) {
        void keyed.retry();

        return;
    }

    if (keyed.busy.value) {
        return;
    }

    const body = { name: name.value, description: description.value, source: props.source, commands: props.commands };

    keyed.send(
        props.action.url,
        body as RequestPayload,
        {
            onAccepted: () => {
                name.value = "";
                description.value = "";
                emit("close");
            },
        },
        ["errors"],
    );
}
</script>

<template>
    <Dialog open :title="action.title" @close="emit('close')">
        <form class="flex flex-col gap-3 p-4" @submit.prevent="save">
            <Field v-model="name" :label="nameLabel" :error="keyed.form.errors.name" required />
            <Field v-model="description" :label="descriptionLabel" :error="keyed.form.errors.description" multiline required />
            <template v-if="keyed.form.errors.source">
                <p class="text-small text-tone-danger" role="alert">{{ keyed.form.errors.source }}</p>
            </template>
            <Button type="submit" variant="primary" :pending="keyed.busy.value">{{ action.sendLabel }}</Button>
            <ReceiptRecovery :action="keyed" />
        </form>
    </Dialog>
</template>
