<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The button that shows the rest of a list below it, and folds it again.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const isOpen = defineModel<boolean>({ required: true });
</script>

<template>
    <BaseButton
        class="flex h-8 items-center gap-1.5 self-start text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-11"
        :aria-expanded="isOpen"
        data-started-agent-more
        @click="isOpen = !isOpen"
    >
        <Icon name="chevron-down" :size="12" :class="{ 'rotate-180': isOpen }" />
        {{ isOpen ? translate("core.frontend.text.folded_text.show_less") : label }}
    </BaseButton>
</template>
