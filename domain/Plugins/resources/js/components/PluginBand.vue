<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * A band across a page of the plugins that asks for one thing or says why something was refused, with its buttons.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon: IconName;
        title: string;
        detail?: string;
        tone?: "quiet" | "warn" | "danger";
    }>(),
    {
        detail: undefined,
        tone: "quiet",
    },
);

const FRAMES = {
    quiet: "border-border-3 bg-bg-2",
    warn: "border-tone-warn/45 bg-bg-2",
    danger: "border-danger-line bg-danger-soft",
} as const;

const ICONS = {
    quiet: "text-text-3",
    warn: "text-tone-warn",
    danger: "text-danger",
} as const;
</script>

<template>
    <div
        class="flex min-h-11.5 flex-wrap items-center gap-2.5 rounded-card border py-1.5 pr-2 pl-3.5 text-field"
        :class="FRAMES[tone]"
        :role="tone === 'quiet' ? undefined : 'alert'"
        data-plugin-band
    >
        <Icon :name="icon" :size="16" class="flex-none" :class="ICONS[tone]" />
        <p class="m-0 min-w-32 flex-1 wrap-anywhere">
            <span class="font-medium text-text">{{ title }}</span>
            <template v-if="detail">
                <span class="ml-2 text-small text-text-3">{{ detail }}</span>
            </template>
        </p>
        <div class="flex flex-none gap-1.5"><slot /></div>
    </div>
</template>
