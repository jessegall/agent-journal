<script setup lang="ts">
import Field from "@components/form/Field.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import type { ScriptTemplateReader } from "@shared/CoreTypes";
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps<{ reader: ScriptTemplateReader }>();
const editing = ref(false);
const removing = ref(false);
const rename = useForm({ name: props.reader.template.name });
const remove = useForm({});

function renameTemplate(): void {
    if (!props.reader.rename) return;
    rename.post(props.reader.rename.url, {
        preserveScroll: true,
        onSuccess: () => { editing.value = false; },
    });
}

function removeTemplate(): void {
    if (!props.reader.remove) return;
    remove.delete(props.reader.remove.url, {
        preserveScroll: true,
        onSuccess: () => { removing.value = false; },
    });
}
</script>

<template>
    <PageHeader :title="reader.template.name">
        <template #detail>{{ reader.template.description }}</template>
        <template #actions>
            <template v-if="reader.rename">
                <Button variant="bordered" @click="editing = true">{{ reader.rename.sendLabel }}</Button>
            </template>
            <template v-if="reader.remove">
                <Button variant="bordered" @click="removing = true">{{ reader.remove.sendLabel }}</Button>
            </template>
        </template>
    </PageHeader>
    <pre class="m-4 overflow-auto rounded-menu border border-line bg-bg-2 p-4 text-small">{{ reader.source }}</pre>

    <template v-if="reader.rename">
        <Dialog :open="editing" :title="reader.rename.title" @close="editing = false">
            <form class="flex flex-col gap-3 p-4" @submit.prevent="renameTemplate">
                <Field v-model="rename.name" label="Name" :error="rename.errors.name" required />
                <Button type="submit" variant="primary" :pending="rename.processing">{{ reader.rename.sendLabel }}</Button>
            </form>
        </Dialog>
    </template>

    <template v-if="reader.remove">
        <Dialog :open="removing" :title="reader.remove.title" @close="removing = false">
            <p class="p-4">Remove {{ reader.template.name }} from your saved templates?</p>
            <template #footer>
                <Button variant="bordered" @click="removing = false">Cancel</Button>
                <Button variant="danger" :pending="remove.processing" @click="removeTemplate">{{ reader.remove.sendLabel }}</Button>
            </template>
        </Dialog>
    </template>
</template>
