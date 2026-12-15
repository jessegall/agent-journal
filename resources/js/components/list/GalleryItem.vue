<script setup lang="ts">
import { computed } from "vue";
import FileThumbnail from "@components/display/FileThumbnail.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { GalleryTileData } from "@/generated/types/core";

/**
 * A gallery's tile drawn as a row of the plain list: an image leads with its own small picture, any other file with the
 * icon of its kind. Whether it is selected passes on to the row.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: GalleryTileData;
}>();

// ----------[ Computed ]----------

const isImage = computed(() => props.item.thumbnail.type === "image");
</script>

<template>
    <ListPageItem :item="item">
        <template v-if="isImage" #lead>
            <span class="size-8 shrink-0 overflow-hidden rounded-field border border-line" data-gallery-item-thumbnail>
                <FileThumbnail :preview="item.thumbnail" />
            </span>
        </template>
    </ListPageItem>
</template>
