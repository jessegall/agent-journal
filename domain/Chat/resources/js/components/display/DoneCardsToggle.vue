<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The line in place of several cards that are done, such as "2 finished", which opens to show them and folds them again.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
}>();

const isOpen = defineModel<boolean>("open", { required: true });
</script>

<template>
    <BaseButton
        class="flex min-w-0 cursor-pointer items-center gap-2 px-3 text-left text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus @max-[480px]:h-11"
        :aria-expanded="isOpen"
        data-done-cards-toggle
        @click="isOpen = !isOpen"
    >
        <Icon
            name="chevron"
            :size="12"
            class="shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            :class="isOpen && 'rotate-90'"
        />
        <Icon name="tick" :size="16" />
        <span class="min-w-0 flex-1 truncate">
            {{ translate("chat.frontend.display.done_cards_toggle.count", { count }) }}
        </span>
    </BaseButton>
</template>
