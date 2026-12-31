<script setup lang="ts">
import { useTemplateRef, watch } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";
import type { BookCarryData } from "@generated/types/testlibraryloans";

/** The newest lent book on its way from the shelf to the desk, drawn by the browser from its start and end. */

// ----------[ Setup ]----------

const props = defineProps<{
    bookCarry: BookCarryData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

const book = useTemplateRef<HTMLElement>("book");

// ----------[ Watchers ]----------

watch(() => [props.bookCarry, book.value], walk, { immediate: true });

// ----------[ Methods ]----------

/** Starts the walk where it stands by now: a negative delay skips what has passed. */
function walk(): void {
    const carry = props.bookCarry;

    if (!carry || !book.value) return;

    const startsAt = Date.parse(carry.startsAt);
    const duration = Date.parse(carry.endsAt) - startsAt;
    // Who asked for less motion sees the end at once.
    const delay = prefersReducedMotion() ? -duration : startsAt - Date.now();

    book.value.getAnimations().forEach((animation) => animation.cancel());
    book.value.animate([{ left: "0%" }, { left: "100%" }], {
        duration,
        delay,
        fill: "both",
    });
}
</script>

<template>
    <div v-if="bookCarry" class="mx-3 mt-3 text-small text-text-3" data-book-carry>
        <div class="relative mr-24 h-6">
            <span ref="book" class="absolute left-0 whitespace-nowrap text-text">{{ bookCarry.title }}</span>
        </div>
    </div>
</template>
