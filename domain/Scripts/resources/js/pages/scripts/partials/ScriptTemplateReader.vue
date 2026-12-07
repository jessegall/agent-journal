<script setup lang="ts">
import Field from "@components/form/Field.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import type { ScriptTemplatePageTargetData } from "@generated/types/scripts";
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";

defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: ScriptTemplatePageTargetData }>();
const editing = ref(false);
const removing = ref(false);
const rename = useForm({ name: props.target.template.name });
const remove = useForm({});

function renameTemplate(): void {
    if (!props.target.rename) return;
    rename.post(props.target.rename.url, {
        preserveScroll: true,
        onSuccess: () => { editing.value = false; },
    });
}

function removeTemplate(): void {
    if (!props.target.remove) return;
    remove.delete(props.target.remove.url, {
        preserveScroll: true,
        onSuccess: () => { removing.value = false; },
    });
}
</script>

<template>
    <PageHeader :title="target.template.name">
        <template #detail>{{ target.template.description }}</template>
        <template #actions>
            <template v-if="target.rename">
                <Button variant="bordered" @click="editing = true">{{ target.rename.sendLabel }}</Button>
            </template>
            <template v-if="target.remove">
                <Button variant="bordered" @click="removing = true">{{ target.remove.sendLabel }}</Button>
            </template>
        </template>
    </PageHeader>
    <pre class="m-4 overflow-auto rounded-menu border border-line bg-bg-2 p-4 text-small">{{ target.source }}</pre>

    <template v-if="target.rename">
        <Dialog :open="editing" :title="target.rename.title" @close="editing = false">
            <form class="flex flex-col gap-3 p-4" @submit.prevent="renameTemplate">
                <Field v-model="rename.name" label="Name" :error="rename.errors.name" required />
                <Button type="submit" variant="primary" :pending="rename.processing">{{ target.rename.sendLabel }}</Button>
            </form>
        </Dialog>
    </template>

    <template v-if="target.remove">
        <Dialog :open="removing" :title="target.remove.title" @close="removing = false">
            <p class="p-4">Remove {{ target.template.name }} from your saved templates?</p>
            <template #footer>
                <Button variant="bordered" @click="removing = false">Cancel</Button>
                <Button variant="danger" :pending="remove.processing" @click="removeTemplate">{{ target.remove.sendLabel }}</Button>
            </template>
        </Dialog>
    </template>
</template>
