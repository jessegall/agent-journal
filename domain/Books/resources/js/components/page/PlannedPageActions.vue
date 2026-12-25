<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { AskData } from "@generated/types/books";
import AskButton from "../ask/AskButton.vue";

/**
 * The ways to have a page written that is only planned.
 */

// ----------[ Setup ]----------

defineProps<{
    editHref: string;
    ask: AskData | null;
}>();
</script>

<template>
    <div class="mt-6.5 flex flex-wrap gap-2" data-planned-page>
        <template v-if="ask"><AskButton :ask="ask" names-writer /></template>
        <SecondaryButton :href="editHref" preserve-state preserve-scroll>
            {{ translate("books.frontend.page.write_yourself") }}
        </SecondaryButton>
    </div>
</template>
