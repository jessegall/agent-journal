<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import type { MachineNameData } from "@generated/types/machines";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

defineProps<{
    machine: MachineNameData;
}>();
</script>

<template>
    <Form
        v-if="machine.rename?.href"
        :action="machine.rename.href"
        method="post"
        :options="{ preserveScroll: true, preserveState: true }"
        #default="{ errors, processing, isDirty }"
    >
        <p class="text-text-3">{{ translate("machines.frontend.here_name") }}</p>
        <div class="flex items-center gap-2">
            <label class="flex items-center gap-2 text-text-3">
                {{ machine.rename.label }}
                <input class="input h-7.5 w-48" name="name" maxlength="60" required :value="machine.name" />
            </label>
            <PrimaryButton v-if="isDirty" type="submit" :disabled="processing">
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </div>
        <FieldNote v-if="errors.name" tone="error">{{ errors.name }}</FieldNote>
    </Form>
</template>
