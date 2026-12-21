<script setup lang="ts">
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";

// ----------[ Setup ]----------

defineProps<{
    density?: "compact" | "panel" | "results" | "spacious";
    title: string;
    text?: string | null;
    icon?: IconName;
    fill?: boolean;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center text-center text-empty text-text-3"
        :class="[
            { 'absolute inset-0': fill },
            { spacious: 'px-6 py-12', compact: 'px-2 py-1', panel: 'p-6', results: 'px-6 pt-8 pb-9' }[
                density ?? 'spacious'
            ],
        ]"
    >
        <p class="flex items-center gap-1.5 font-medium text-text-2" data-empty-state-title>
            <template v-if="icon">
                <Icon :name="icon" :size="16" class="shrink-0" />
            </template>
            <span>{{ title }}</span>
        </p>
        <slot name="description">
            <template v-if="text">
                <p class="mt-1 max-w-[42ch]">{{ text }}</p>
            </template>
        </slot>
        <template v-if="$slots.default">
            <div class="mt-3 w-full"><slot /></div>
        </template>
        <slot name="actions" />
    </div>
</template>
