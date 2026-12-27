<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import type { MachineRowData } from "@generated/types/terminals";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

defineProps<{
    machine: MachineRowData;
}>();
</script>

<template>
    <Form
        v-if="machine.changeLimit?.href"
        :action="machine.changeLimit.href"
        method="post"
        :options="{ preserveScroll: true, preserveState: true }"
        #default="{ errors, processing, isDirty }"
    >
        <div class="flex items-center gap-2">
            <label class="flex items-center gap-2 text-text-3">
                {{ machine.changeLimit.label }}
                <input
                    class="input h-7.5 w-16"
                    name="agentsAtOnce"
                    type="number"
                    min="1"
                    max="100"
                    required
                    :value="machine.room.agentsAtOnce"
                />
            </label>
            <PrimaryButton v-if="isDirty" type="submit" :disabled="processing">
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </div>
        <FieldNote v-if="errors.agentsAtOnce" tone="error">{{ errors.agentsAtOnce }}</FieldNote>
    </Form>
    <span v-else class="text-text-3">
        {{ translate("terminals.frontend.machines.limit", { limit: machine.room.agentsAtOnce }) }}
    </span>
</template>
