<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import DangerZone from "./DangerZone.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import { factoryReset } from "@/routes/settings";

/**
 * Settings › System: the factory reset, which removes everything the journal holds and installs it again as new. It
 * asks for the confirmation sentence typed in full before the button works.
 */
const CONFIRMATION = "factory reset the journal";

const isAsking = ref(false);
const form = useForm({ confirmation: "" });
const isConfirmed = computed(() => form.confirmation === CONFIRMATION);

function close(): void {
    isAsking.value = false;
    form.reset();
    form.clearErrors();
}

function reset(): void {
    form.post(factoryReset().url, { preserveScroll: true, onSuccess: close });
}
</script>

<template>
    <section class="space-y-4 p-4" data-setting-reader="system">
        <h2 class="text-title font-medium">System</h2>
        <DangerZone
            title="Factory reset"
            line="Removes every agent, message, task, setting and container, and installs the journal again as new. This cannot be undone."
        >
            <template #action>
                <Button variant="danger" data-factory-reset @click="isAsking = true">Factory reset</Button>
            </template>
        </DangerZone>
        <Dialog :open="isAsking" title="Factory reset" size="sm" @close="close">
            <template #description>
                Everything the journal holds is removed and it starts again as a new installation within a minute.
            </template>
            <Field :label="`Type &quot;${CONFIRMATION}&quot; to confirm`" :error="form.errors.confirmation">
                <Input v-model="form.confirmation" autocomplete="off" data-factory-reset-confirmation />
            </Field>
            <template #footer>
                <Button variant="bordered" @click="close">Cancel</Button>
                <Button variant="danger" :disabled="!isConfirmed" :pending="form.processing" data-factory-reset-confirm @click="reset">
                    Reset the journal
                </Button>
            </template>
        </Dialog>
    </section>
</template>
