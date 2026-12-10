<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { StateTone } from "@components/feedback/StateBadge.vue";
import type { SetupsPage } from "@generated/types/setups";
import type { ItemMark } from "@generated/types/core";

/**
 * Settings › Setups: every setup the owner was offered, led by a dot of where it stands, and a menu on each row to
 * continue, start or restart it.
 */
defineProps<SetupsPage>();

function toneOf(mark: ItemMark | null): StateTone {
    if (mark === "done") return "good";
    if (mark === null) return "quiet";

    return "busy";
}
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey"
        :is-reader-shown="false" data-setups>
        <template #row="{ item, selected }">
            <ListPageItem :item="item" :selected="selected">
                <template #lead>
                    <StateBadge :label="item.markLabel ?? ''" :tone="toneOf(item.mark)" is-word-hidden data-setup-state />
                </template>
            </ListPageItem>
        </template>
    </ListPageLayout>
</template>
