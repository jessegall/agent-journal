<script setup lang="ts">
import PagerStep from "@components/list/PagerStep.vue";
import type { ListPagePagerData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * The pager under a paged list: the way to the first, previous, next and last page around the page it is on; a list of
 * one page has none. A list names the props a step reads again in `only`, and keeps what is typed with `preserveState`.
 */

// ----------[ Setup ]----------

defineProps<ListPagePagerData & { only?: string[]; preserveState?: boolean }>();
</script>

<template>
    <template v-if="lastPage > 1">
        <nav
            class="flex items-center gap-3 px-4 py-3 text-small"
            :aria-label="translate('core.frontend.list.pager.pages')"
            data-list-pager
        >
            <PagerStep :href="first_page_url ?? undefined" :only="only" :preserve-state="preserveState">
                {{ translate("core.frontend.list.pager.first") }}
            </PagerStep>
            <PagerStep :href="prev_page_url ?? undefined" :only="only" :preserve-state="preserveState">
                {{ translate("core.frontend.list.pager.previous") }}
            </PagerStep>
            <span class="text-text-3" data-list-pager-position>
                {{ translate("core.frontend.list.pager.page_of", { page, last_page: lastPage }) }}
            </span>
            <PagerStep :href="next_page_url ?? undefined" :only="only" :preserve-state="preserveState">
                {{ translate("core.frontend.list.pager.next") }}
            </PagerStep>
            <PagerStep :href="last_page_url ?? undefined" :only="only" :preserve-state="preserveState">
                {{ translate("core.frontend.list.pager.last") }}
            </PagerStep>
        </nav>
    </template>
</template>
