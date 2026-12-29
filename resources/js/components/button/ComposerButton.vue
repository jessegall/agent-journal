<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A round quiet button inside a message field that opens a menu: a mark, a name, a grey word and an arrow. The grey word
 * gives way before the name. Attributes land on the button, such as disabled.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    note?: string | null;
    expanded?: boolean;
    panelId?: string;
}>();
</script>

<template>
    <BaseButton
        aria-haspopup="dialog"
        :aria-expanded="expanded"
        :aria-controls="panelId"
        class="relative inline-flex h-7 max-w-60 min-w-0 items-center gap-1.5 rounded-full px-2 text-field whitespace-nowrap text-text-2 transition-colors duration-(--duration-hover) hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-45 aria-expanded:bg-sel aria-expanded:text-text pointer-coarse:h-10"
        data-composer-button
    >
        <slot name="leading" />
        <span class="truncate">{{ label }}</span>
        <template v-if="note">
            <span class="shrink-[99] truncate text-text-3">{{ note }}</span>
        </template>
        <Icon name="chevron-down" :size="12" class="shrink-0 text-text-3" />
    </BaseButton>
</template>
