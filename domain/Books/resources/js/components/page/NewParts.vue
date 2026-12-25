<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import { prefersReducedMotion } from "@shared/reducedMotion";
import { translate } from "@shared/translate";
import type { BookPageNewsData } from "@generated/types/books";

/**
 * How many pieces of the page are new to its reader, with the way to each of them and to the next page with something new.
 */

// ----------[ Setup ]----------

defineProps<{
    news: BookPageNewsData;
    nextNewHref: string | null;
}>();

/** How far below the top of the page a new piece is put. */
const READING_LINE = 96;

// ----------[ Methods ]----------

function goToPart(step: -1 | 1): void {
    const page = document.querySelector<HTMLElement>("[data-reader-scroll]");

    if (page === null) return;

    const top = page.getBoundingClientRect().top + READING_LINE;
    const places = [...page.querySelectorAll("[data-new-part]")].map((part) => part.getBoundingClientRect().top - top);
    const next = step === 1 ? places.find((place) => place > 1) : places.findLast((place) => place < -1);

    if (next === undefined) return;

    page.scrollBy({ top: next, behavior: prefersReducedMotion() ? "instant" : "smooth" });
}
</script>

<template>
    <div class="flex items-center gap-0.5 text-body" data-new-parts>
        <span class="px-2 text-text">{{ news.label }}</span>
        <IconButton
            icon="chevron"
            class="-rotate-90"
            :label="translate('books.frontend.page.previous_part')"
            @click="goToPart(-1)"
        />
        <IconButton
            icon="chevron"
            class="rotate-90"
            :label="translate('books.frontend.page.next_part')"
            @click="goToPart(1)"
        />
        <template v-if="nextNewHref">
            <Link
                :href="nextNewHref"
                preserve-state
                class="ml-1.5 flex h-7 items-center gap-1.5 rounded-control px-2 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                data-next-new-page
            >
                {{ translate("books.frontend.page.next_new") }}
                <Icon name="chevron" :size="11" />
            </Link>
        </template>
    </div>
</template>
