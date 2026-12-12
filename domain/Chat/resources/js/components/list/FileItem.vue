<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { FileListItemData } from "@generated/types/chat";

/**
 * One file on the Files page: its name and line, and, while it is not shared, the button that moves it to the
 * shared folder.
 */
const props = defineProps<{ item: FileListItemData }>();

function share(): void {
    if (props.item.shareHref !== null) router.post(props.item.shareHref, {}, { preserveScroll: true, only: ["results"] });
}
</script>

<template>
    <ListPageItem :item="item">
        <template v-if="item.shareHref !== null" #trail>
            <Button variant="bordered" size="sm" data-file-share @click.stop.prevent="share">{{ item.shareLabel }}</Button>
        </template>
    </ListPageItem>
</template>
