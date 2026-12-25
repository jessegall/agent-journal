<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { translate } from "@shared/translate";

/**
 * Beside the name above the contents: a pencil that lets the reader change the contents, and Done while they do.
 */

// ----------[ Setup ]----------

const isEditing = defineModel<boolean>({ required: true });
</script>

<template>
    <template v-if="isEditing">
        <PrimaryButton data-contents-done @click="isEditing = false">
            {{ translate("core.frontend.reading.done") }}
        </PrimaryButton>
    </template>
    <template v-else>
        <IconButton
            icon="pencil"
            :label="translate('core.frontend.reading.edit_contents')"
            data-edit-contents
            @click="isEditing = true"
        />
    </template>
</template>
