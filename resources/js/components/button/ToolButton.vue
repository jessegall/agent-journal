<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * A quiet button of a toolbar: an icon with its name, pressed while what it opens is open. In a toolbar under 540 px
 * wide only the pressed one shows its name.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon: IconName;
        label: string;
        pressed?: boolean;
        href?: string;
    }>(),
    {
        pressed: undefined,
        href: undefined,
    },
);
</script>

<template>
    <BaseButton
        :href="href"
        :aria-pressed="pressed"
        :aria-label="label"
        :title="label"
        class="inline-flex h-5.5 min-w-0 flex-none items-center gap-1.5 rounded-control px-2 text-[11px] whitespace-nowrap transition-colors duration-(--duration-hover) pointer-coarse:h-7 pointer-coarse:min-w-7 pointer-coarse:justify-center"
        :class="pressed ? 'bg-sel text-text' : 'text-text-3 hover:bg-hover hover:text-text'"
        data-tool-button
    >
        <Icon :name="icon" :size="12" />
        <span class="truncate" :class="{ '@max-[540px]:hidden': !pressed }">{{ label }}</span>
    </BaseButton>
</template>
