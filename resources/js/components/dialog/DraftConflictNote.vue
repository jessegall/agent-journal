<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * Tells which fields the draft suggests other text for, with a button that takes the draft's text.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: string;
}>();

const emit = defineEmits<{
    use: [];
}>();

const USE_DRAFT = translate("core.frontend.dialog.creation.use_draft");
</script>

<template>
    <div class="mb-3 flex items-center justify-between gap-3" data-creation-draft-conflict>
        <p class="text-small text-text-3">
            {{ translate("core.frontend.dialog.creation.draft_differs", { fields }) }}
        </p>
        <SecondaryButton @click="emit('use')">{{ USE_DRAFT }}</SecondaryButton>
    </div>
</template>
