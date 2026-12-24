<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { DriverMarkData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * Says that somebody else changed these values last, with the mark of the agent that did and a way to put them back.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: DriverMarkData | null;
}>();

const emit = defineEmits<{
    undo: [];
}>();
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small text-text-2 pointer-coarse:text-body" data-changed>
        <template v-if="mark">
            <DriverIcon :mark="mark" :size="14" />
        </template>
        <span role="status">{{ translate("automation.frontend.draft.changed") }}</span>
        <IconButton :label="translate('automation.frontend.draft.undo')" icon="reset" @click="emit('undo')" />
    </span>
</template>
