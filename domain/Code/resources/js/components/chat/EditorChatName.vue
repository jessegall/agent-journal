<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The name of the chat that goes with the editor, on top of its panel; a press asks for another one.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string | null;
}>();

const emit = defineEmits<{
    change: [];
}>();

const CHOOSE = translate("code.frontend.chat.choose");
</script>

<template>
    <SecondaryButton class="ml-2 min-w-0" data-editor-chat @click="emit('change')">
        <Icon name="speech" :size="14" class="flex-none" />
        <span class="truncate">{{ label ?? CHOOSE }}</span>
        <Icon name="chevron" :size="10" class="flex-none rotate-90 text-text-3" />
    </SecondaryButton>
</template>
