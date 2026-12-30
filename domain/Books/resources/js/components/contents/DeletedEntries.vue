<script setup lang="ts">
import { watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import ListPager from "@components/list/ListPager.vue";
import { useFold } from "@/composables/useFold";
import { timeOrDate } from "@shared/format";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import type { DeletedEntriesData, DeletedEntryData } from "@generated/types/books";

/**
 * The chapters and pages that were deleted from a book, folded under one line, each with the way to put it back; a page
 * of them is read when unfolded, and again once their number changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    count: number;
    deleted?: DeletedEntriesData;
}>();

const emit = defineEmits<{
    putBack: [entry: DeletedEntryData];
}>();

// ----------[ Composables ]----------

const { isOpen, contentId, toggle } = useFold();

// ----------[ Watchers ]----------

watch([isOpen, () => props.count], ([open]) => {
    if (open) reloadProps({ only: ["deletedEntries"] });
});

// ----------[ Methods ]----------

function lineOf({ detail, name, time }: DeletedEntryData): string {
    return [detail, name, timeOrDate(time, new Date())].join(" · ");
}
</script>

<template>
    <div class="mt-2" data-deleted-entries>
        <BaseButton
            class="flex h-8 items-center gap-2.5 rounded-control px-1 text-body text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:text-[15px]"
            :aria-expanded="isOpen"
            :aria-controls="contentId"
            @click="toggle"
        >
            <Icon
                name="chevron"
                :size="14"
                class="transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            />
            {{ translate("books.frontend.contents.all_deleted", { count }) }}
        </BaseButton>
        <FoldRegion :id="contentId" :is-open="isOpen">
            <template v-if="!deleted">
                <SkeletonLines :label="translate('core.frontend.reading.loading')" :count="3" />
            </template>
            <template v-else>
                <ul class="m-0 list-none p-0">
                    <template v-for="entry in deleted.entries" :key="entry.id">
                        <li class="flex items-center gap-2 py-1.5 pl-7.5" data-deleted-entry>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-body text-text-2">{{ entry.title }}</span>
                                <span class="block truncate text-small text-text-3">{{ lineOf(entry) }}</span>
                            </span>
                            <SecondaryButton size="small" class="max-[760px]:h-9" @click="emit('putBack', entry)">
                                {{ translate("books.frontend.page.put_back") }}
                            </SecondaryButton>
                        </li>
                    </template>
                </ul>
            </template>
            <template v-if="deleted">
                <ListPager v-bind="deleted.pager" :only="['deletedEntries']" preserve-state />
            </template>
        </FoldRegion>
    </div>
</template>
