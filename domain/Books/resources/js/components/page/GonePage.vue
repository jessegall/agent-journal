<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import StateButton from "@components/button/StateButton.vue";
import Icon from "@components/icon/Icon.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import { timeOrDate } from "@shared/format";
import { translate } from "@shared/translate";
import type { BookPageDeletionData } from "@generated/types/books";
import { usePutBack } from "../../composables/usePutBack";

/**
 * What a link to a deleted page leads to: that it is gone, who deleted it, the way to put it back, and the pages that stand close to it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    deletion: BookPageDeletionData;
    bookHref: string;
}>();

// ----------[ Composables ]----------

const { form, putBack } = usePutBack(() => props.deletion);
</script>

<template>
    <div class="mx-auto max-w-150 pt-[calc(30dvh-80px)]" data-gone-page>
        <ReadingState
            icon="page"
            :title="translate('books.frontend.page.gone')"
            :detail="
                [translate('books.frontend.page.deleted'), deletion.name, timeOrDate(deletion.time, new Date())].join(
                    ' · ',
                )
            "
        >
            <StateButton :pending="form.processing" data-put-back @click="putBack">
                {{ translate("books.frontend.page.put_back") }}
            </StateButton>
            <StateButton :href="bookHref">{{ translate("core.frontend.reading.contents") }}</StateButton>
        </ReadingState>
        <template v-if="deletion.nearPages.length > 0">
            <p class="m-0 mt-8 mb-1 text-small text-text-3">{{ translate("books.frontend.page.close_to_it") }}</p>
            <template v-for="page in deletion.nearPages" :key="page.href">
                <Link
                    :href="page.href"
                    preserve-state
                    class="grid h-9.5 grid-cols-[216px_minmax(0,1fr)_auto] items-center border-b border-line text-body hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus max-[760px]:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <span class="truncate pr-4 text-text">{{ page.title }}</span>
                    <span class="truncate text-text-3 max-[760px]:hidden">{{ page.line }}</span>
                    <Icon name="chevron" :size="12" class="mx-1.5 text-text-3" />
                </Link>
            </template>
        </template>
    </div>
</template>
