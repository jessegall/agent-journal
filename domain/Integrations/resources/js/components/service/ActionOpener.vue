<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * The button that opens and closes what an action does and takes.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();

const isOpen = defineModel<boolean>({ required: true });
</script>

<template>
    <IconButton
        icon="chevron"
        size="sm"
        :icon-size="12"
        :label="translate('integrations.frontend.proposal_review.more', { name })"
        :tooltip="false"
        :expanded="isOpen"
        :class="{ 'rotate-90': isOpen }"
        data-action-more
        @click="isOpen = !isOpen"
    />
</template>
