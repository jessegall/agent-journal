<script setup lang="ts">
import { computed } from "vue";
import ListItemFacts from "@components/list/ListItemFacts.vue";
import SharedLine from "@components/text/SharedLine.vue";
import TypeLine from "@components/text/TypeLine.vue";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The line under the name of an item of a list page, after the time since when it holds in the viewer's clock, with who
 * finds it as well at its right end; an item with facts shows those instead.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ListPageItemData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const text = computed(() => {
    const { line, lineSince } = props.item;

    if (!lineSince) return line;

    const time = shortMoment(lineSince, now.value);

    return translate("core.frontend.list.list_page_item_line.since", { time, line: line ?? "" });
});
</script>

<template>
    <template v-if="item.facts">
        <ListItemFacts :facts="item.facts" shows-priority shows-details />
    </template>
    <template v-else>
        <SharedLine :shared-with="item.sharedWith" :has-menu="item.contextMenu !== null">
            <TypeLine :type="item.lineType" :text="text" />
        </SharedLine>
    </template>
</template>
