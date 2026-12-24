<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import { translate } from "@shared/translate";

/**
 * The fields of one value of an automation, open under its line, with Save and Cancel.
 */

// ----------[ Setup ]----------

defineProps<{
    canSave: boolean;
    isSaving: boolean;
    error?: string;
}>();

const emit = defineEmits<{
    save: [];
    cancel: [];
}>();
</script>

<template>
    <form
        class="my-2 max-w-160 rounded-xl border border-border bg-raised"
        data-fact-editor
        @submit.prevent="emit('save')"
        @keydown.esc.stop="emit('cancel')"
    >
        <slot />
        <template v-if="error">
            <FieldNote tone="error" role="alert" class="px-3.5 pb-2">{{ error }}</FieldNote>
        </template>
        <div class="flex justify-end gap-2 border-t border-line p-2.5">
            <GhostButton @click="emit('cancel')">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton type="submit" :pending="isSaving" :disabled="!canSave" data-fact-save>
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </div>
    </form>
</template>
