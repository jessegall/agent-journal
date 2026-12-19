<script setup lang="ts">
/**
 * A chat bubble on the side and in the colour it is given, its corner pointing to that side, and faded when asked. The
 * place it stands in decides how wide it may grow.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        side: "left" | "right";
        color: "primary" | "secondary";
        faded?: boolean;
        as?: string;
    }>(),
    {
        faded: false,
        as: "div",
    },
);

const SIDE_CLASSES = {
    left: "self-start w-fit max-w-[92%] rounded-[10px_10px_10px_4px]",
    right: "self-end max-w-full rounded-[10px_10px_4px_10px]",
} as const;

const COLOR_CLASSES = {
    primary: "bg-(--bubble)",
    secondary: "bg-(--bubble-agent)",
} as const;
</script>

<template>
    <component
        :is="as"
        class="px-3 py-2"
        :class="[SIDE_CLASSES[side], COLOR_CLASSES[color], { 'opacity-60': faded }]"
        data-chat-bubble
    >
        <slot />
    </component>
</template>

<style>
:root {
    --bubble: #f4f2ef;
    --bubble-agent: #f8f7f5;
}

.dark {
    --bubble: #1c1c1f;
    --bubble-agent: #161718;
}
</style>
