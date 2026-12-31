<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachineRoomLineData } from "@generated/types/machines";
import { translate } from "@shared/translate";

/**
 * How many agents a machine runs at once, changed where it stands.
 */

// ----------[ Setup ]----------

defineProps<{
    room: MachineRoomLineData;
}>();
</script>

<template>
    <template v-if="room.changeLimit?.href">
        <Form
            :action="room.changeLimit.href"
            method="post"
            :options="{ preserveScroll: true, preserveState: true }"
            #default="{ errors, processing, isDirty }"
        >
            <SettingsItem :title="room.changeLimit.label">
                <template v-if="errors.agentsAtOnce" #under>
                    <FieldNote tone="error">{{ errors.agentsAtOnce }}</FieldNote>
                </template>
                <template v-if="isDirty">
                    <PrimaryButton type="submit" :disabled="processing">
                        {{ translate("core.frontend.words.save") }}
                    </PrimaryButton>
                </template>
                <input
                    class="input h-7.5 w-16"
                    name="agentsAtOnce"
                    type="number"
                    min="1"
                    max="100"
                    required
                    :aria-label="room.changeLimit.label"
                    :value="room.agentsAtOnce"
                />
            </SettingsItem>
        </Form>
    </template>
    <template v-else>
        <SettingsItem :title="translate('machines.frontend.limit', { limit: room.agentsAtOnce })" />
    </template>
</template>
