<script setup lang="ts">
import { computed } from "vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import { translate } from "@shared/translate";
import type { TriggerFormData } from "@generated/types/core";
import type { TriggerPluralData } from "@generated/types/skills";
import TriggerEditor from "./TriggerEditor.vue";
import TriggerPicker, { type PickedTrigger } from "@components/triggers/TriggerPicker.vue";

/**
 * The row that is open: the chooser while no trigger is chosen, then the fields of the chosen one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chosen: string | null;
    filled: Record<string, unknown>;
    forms?: TriggerFormData[];
    plurals?: TriggerPluralData[];
    errors: Record<string, string>;
    isNew?: boolean;
    isSaving?: boolean;
}>();

const emit = defineEmits<{
    pick: [picked: PickedTrigger];
    save: [row: Record<string, unknown>];
    close: [];
    remove: [];
    reload: [];
    change: [];
}>();

// ----------[ Computed ]----------

const form = computed(() => props.forms?.find((offered) => offered.key === props.chosen));
</script>

<template>
    <TriggerEditor
        v-if="form"
        :form="form"
        :row="filled"
        :plurals="plurals"
        :errors="errors"
        :is-new="isNew"
        :is-changed-elsewhere="'triggerVersion' in errors"
        :is-saving="isSaving"
        @save="emit('save', $event)"
        @cancel="emit('close')"
        @remove="emit('remove')"
        @reload="emit('reload')"
        @change="emit('change')"
    />
    <li v-else class="rounded-xl border border-border-2 bg-raised">
        <TriggerPicker v-if="forms" :forms="forms" @pick="emit('pick', $event)" @close="emit('close')" />
        <LoadingText v-else :text="translate('core.frontend.triggers.search')" />
    </li>
</template>
