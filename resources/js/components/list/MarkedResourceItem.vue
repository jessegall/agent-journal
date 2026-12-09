<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * A record drawn as its resource item, with a tick in the good tone at the right end when it is done, such as a
 * connected project or a signed-in account. A caller that knows the record is done names the tick's label itself.
 */
const props = withDefaults(defineProps<{ item: ListPageItemData; doneLabel?: string }>(), { doneLabel: undefined });

const tickLabel = computed(() => props.doneLabel ?? (props.item.mark === "done" ? props.item.markLabel : null));
</script>

<template>
    <span class="flex min-w-0 items-center gap-2.5">
        <span class="min-w-0 flex-1"><ResourceItem :item="item" /></span>
        <template v-if="tickLabel">
            <span class="inline-flex shrink-0 text-tone-good" role="img" :aria-label="tickLabel" :title="tickLabel" data-resource-done>
                <Icon name="tick" :size="14" />
            </span>
        </template>
    </span>
</template>
