<script setup lang="ts">
/**
 * One number of a check above its name, such as 330 Files; the new ones and the gone ones each have their colour.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        value: string;
        label: string;
        tone?: "plain" | "new" | "gone";
    }>(),
    {
        tone: "plain",
    },
);

const TONES = {
    plain: "text-text",
    new: "text-tone-warn",
    gone: "text-tone-good",
} as const;
</script>

<template>
    <div class="flex-none" :data-finding-number="label">
        <b class="block text-[20px] leading-[1.2] font-semibold tabular-nums" :class="TONES[tone]">{{ value }}</b>
        <span class="text-small text-text-3">{{ label }}</span>
    </div>
</template>
