<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The line on top of a dock with several cards, such as "3 docked" and "1 waits for you", which folds the dock to itself
 * and opens it again.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
    waitingCount: number;
    isOpen: boolean;
}>();

const emit = defineEmits<{
    toggle: [];
}>();
</script>

<template>
    <BaseButton
        class="flex h-7 w-full cursor-pointer items-center gap-2 px-3 text-left text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus @max-[480px]:h-11"
        :aria-expanded="isOpen"
        data-dock-fold
        @click="emit('toggle')"
    >
        <span class="shrink-0">{{ translate("chat.frontend.dock.docked", { count }) }}</span>
        <template v-if="waitingCount">
            <span class="min-w-0 truncate text-tone-warn" data-dock-waiting>
                {{ translate("chat.frontend.dock.waiting", { count: waitingCount }) }}
            </span>
        </template>
        <Icon
            name="chevron"
            :size="12"
            class="ml-auto shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            :class="isOpen && 'rotate-90'"
        />
    </BaseButton>
</template>
