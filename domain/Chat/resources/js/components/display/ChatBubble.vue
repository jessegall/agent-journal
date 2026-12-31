<script setup lang="ts">
/**
 * One message of a chat: the viewer's own in a bubble on the right, another person's in the same bubble on the left, an
 * agent's as words on the page, faded when asked and in a softer colour when it is narration. The place it stands in decides how wide it may grow.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isOwn: boolean;
        isPerson?: boolean;
        faded?: boolean;
        isNarration?: boolean;
        as?: string;
    }>(),
    {
        isPerson: false,
        faded: false,
        isNarration: false,
        as: "div",
    },
);
</script>

<template>
    <component
        :is="as"
        :class="[
            isOwn ? 'max-w-full self-end' : 'self-start',
            {
                'bg-(--bubble) px-3 py-2': isOwn || isPerson,
                'rounded-[10px_10px_4px_10px]': isOwn,
                'max-w-[78%] rounded-[10px_10px_10px_4px]': isPerson && !isOwn,
                'w-full max-w-[92%] has-[[data-chart-block]]:max-w-full has-[[data-chart-block]]:[&_:is(p,ul,ol,h1,h2,h3,h4,pre,blockquote,table)]:max-w-[92%]':
                    !isOwn && !isPerson,
                'opacity-60': faded,
                'text-text-2': isNarration,
            },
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
