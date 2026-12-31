<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachineNameData } from "@generated/types/machines";
import { translate } from "@shared/translate";

/**
 * The name of a machine, changed where it stands.
 */

// ----------[ Setup ]----------

defineProps<{
    machine: MachineNameData;
}>();
</script>

<template>
    <template v-if="machine.rename?.href">
        <Form
            :action="machine.rename.href"
            method="post"
            :options="{ preserveScroll: true, preserveState: true }"
            #default="{ errors, processing, isDirty }"
        >
            <SettingsItem :title="machine.rename.label" :line="translate('machines.frontend.here_name')">
                <template v-if="errors.name" #under>
                    <FieldNote tone="error">{{ errors.name }}</FieldNote>
                </template>
                <template v-if="isDirty">
                    <PrimaryButton type="submit" :disabled="processing">
                        {{ translate("core.frontend.words.save") }}
                    </PrimaryButton>
                </template>
                <input
                    class="input h-7.5 w-48"
                    name="name"
                    maxlength="60"
                    required
                    :aria-label="machine.rename.label"
                    :value="machine.name"
                />
            </SettingsItem>
        </Form>
    </template>
</template>
