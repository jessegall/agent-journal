<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * Says in the footer of a form which fields the draft suggests other text for, with a button that takes it.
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
    <div class="flex min-w-0 items-center gap-3" data-creation-draft-conflict>
        <p class="m-0 line-clamp-2 text-small text-text-3">
            {{ translate("core.frontend.dialog.creation.draft_differs", { fields }) }}
        </p>
        <SecondaryButton size="small" @click="emit('use')">{{ USE_DRAFT }}</SecondaryButton>
    </div>
</template>
