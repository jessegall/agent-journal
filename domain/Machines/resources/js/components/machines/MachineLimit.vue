<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import type { MachineRoomLineData } from "@generated/types/machines";
import { translate } from "@shared/translate";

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
            <div class="flex items-center gap-2">
                <label class="flex items-center gap-2 text-text-3">
                    {{ room.changeLimit.label }}
                    <input
                        class="input h-7.5 w-16"
                        name="agentsAtOnce"
                        type="number"
                        min="1"
                        max="100"
                        required
                        :value="room.agentsAtOnce"
                    />
                </label>
                <template v-if="isDirty">
                    <PrimaryButton type="submit" :disabled="processing">
                        {{ translate("core.frontend.words.save") }}
                    </PrimaryButton>
                </template>
            </div>
            <template v-if="errors.agentsAtOnce">
                <FieldNote tone="error">{{ errors.agentsAtOnce }}</FieldNote>
            </template>
        </Form>
    </template>
    <template v-else>
        <span class="text-text-3">
            {{ translate("machines.frontend.limit", { limit: room.agentsAtOnce }) }}
        </span>
    </template>
</template>
