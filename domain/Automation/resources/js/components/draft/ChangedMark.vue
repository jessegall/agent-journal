<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * Says that somebody else changed these values last, with a way to put them back.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    undo: [];
}>();
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small text-text-2 pointer-coarse:text-body" data-changed>
        <span role="status">{{ translate("automation.frontend.draft.changed") }}</span>
        <IconButton :label="translate('automation.frontend.draft.undo')" icon="reset" @click="emit('undo')" />
    </span>
</template>
