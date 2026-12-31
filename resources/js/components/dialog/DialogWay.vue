<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";

/**
 * One large way on in a dialog: its icon, its name and one line about it.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: ShownIconName;
    label: string;
    line: string;
}>();
</script>

<template>
    <BaseButton
        class="flex w-full items-center gap-3.5 rounded-lg border border-border-3 bg-bg px-4 py-4 text-left hover:bg-hover"
    >
        <Icon :name="icon" class="flex-none text-text-3" />
        <span class="min-w-0 flex-1">
            <b class="block text-body font-medium text-text">{{ label }}</b>
            <small class="block text-small text-text-3">{{ line }}</small>
        </span>
    </BaseButton>
</template>
