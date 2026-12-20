<script setup lang="ts">
/**
 * One message of a chat: the viewer's own in a bubble on the right, anyone else's as words on the page, and faded when
 * asked. The place it stands in decides how wide it may grow.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isOwn: boolean;
        faded?: boolean;
        as?: string;
    }>(),
    {
        faded: false,
        as: "div",
    },
);
</script>

<template>
    <component
        :is="as"
        :class="[
            isOwn
                ? 'max-w-full self-end rounded-[10px_10px_4px_10px] bg-(--bubble) px-3 py-2'
                : 'w-full max-w-[92%] self-start',
            { 'opacity-60': faded },
        ]"
        data-chat-bubble
    >
        <slot />
    </component>
</template>

<style>
:root {
    --bubble: #f4f2ef;
}

.dark {
    --bubble: #1c1c1f;
}
</style>
