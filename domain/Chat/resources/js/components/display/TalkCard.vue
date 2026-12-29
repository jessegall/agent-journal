<script setup lang="ts">
import QuoteCardButton from "../conversation/QuoteCardButton.vue";

/**
 * The card of something agents wrote each other in a chat. Its slots hold the line above it, the words, what stands at
 * the left and at the right of its last line, and the lines under that. The quote is what a reply to the card cites,
 * and the subject whom that reply is about.
 */

// ----------[ Setup ]----------

defineProps<{
    quote: string;
    subject: string;
}>();
</script>

<template>
    <article class="w-full max-w-120 rounded-[10px] bg-bg-2 px-3 pt-[9px] pb-2 text-text-2">
        <slot name="head" />
        <slot />
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
            <slot name="state" />
            <span class="ml-auto"><QuoteCardButton :quote="quote" :subject="subject" /></span>
            <slot name="open" />
        </footer>
        <slot name="lines" />
    </article>
</template>
