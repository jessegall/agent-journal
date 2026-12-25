<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { WriterChatData } from "@generated/types/books";
import AskButton from "../ask/AskButton.vue";

/**
 * The ways to have a page written that is only planned.
 */

// ----------[ Setup ]----------

defineProps<{
    editHref: string;
    writerChat: WriterChatData | null;
}>();
</script>

<template>
    <div class="mt-6 mb-13 flex flex-wrap gap-2 max-[760px]:mb-9" data-planned-page>
        <template v-if="writerChat"><AskButton :writer-chat="writerChat" names-writer class="h-8 px-3.5" /></template>
        <SecondaryButton class="h-8 px-3.5" :href="editHref" preserve-state preserve-scroll>
            {{ translate("books.frontend.page.write_yourself") }}
        </SecondaryButton>
    </div>
</template>
