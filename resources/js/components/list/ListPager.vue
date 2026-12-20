<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { ListPagePagerData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * The pager under a paged list: the page it is on, then the way to the first, previous, next and last page; a list of
 * one page has none. A list names the props a step reads again in `only`, and keeps what is typed with `preserveState`.
 */

// ----------[ Types ]----------

type PagerStep = { icon: IconName; label: string; href: string | null };

// ----------[ Setup ]----------

const props = defineProps<ListPagePagerData & { only?: string[]; preserveState?: boolean }>();

// ----------[ Computed ]----------

const steps = computed<PagerStep[]>(() => [
    { icon: "first", label: translate("core.frontend.list.pager.first"), href: props.first_page_url },
    { icon: "chevron-back", label: translate("core.frontend.list.pager.previous"), href: props.prev_page_url },
    { icon: "chevron", label: translate("core.frontend.list.pager.next"), href: props.next_page_url },
    { icon: "last", label: translate("core.frontend.list.pager.last"), href: props.last_page_url },
]);
</script>

<template>
    <template v-if="lastPage > 1">
        <nav
            class="flex h-11 flex-none items-center gap-0.5 border-t border-line bg-bg pr-2 pl-4 text-small text-text-3"
            :aria-label="translate('core.frontend.list.pager.pages')"
            data-list-pager
        >
            <span class="min-w-0 flex-1 tabular-nums" data-list-pager-position>
                {{ translate("core.frontend.list.pager.page_of", { page, last_page: lastPage }) }}
            </span>
            <template v-for="step in steps" :key="step.icon">
                <IconButton
                    :icon="step.icon"
                    size="lg"
                    round
                    :label="step.label"
                    :href="step.href ?? undefined"
                    :disabled="!step.href"
                    v-bind="step.href ? { only, preserveState, preserveScroll: true } : {}"
                />
            </template>
        </nav>
    </template>
</template>
