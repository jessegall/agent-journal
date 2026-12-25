<script setup lang="ts">
import { computed } from "vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { useReadingPage } from "@/composables/readingPage";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderTextPartData } from "@generated/types/core";
import type { BookPageStateData } from "@generated/types/books";

/**
 * On a phone, everything that can be done with a page of a book and with the book, in one sheet.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pageState: BookPageStateData;
    textPart: ReaderTextPartData | null;
}>();

// ----------[ Composables ]----------

const reading = useReadingPage();
const { choose } = useHostedActions();
const { copy } = useCopy();

// ----------[ Computed ]----------

const link = computed(() => new URL(props.pageState.href, window.location.origin).href);
</script>

<template>
    <Menu :label="translate('books.frontend.page.menu')" :keeps-mounted="false" sheet-on-phone data-phone-page-menu>
        <template v-if="textPart">
            <MenuItem :href="pageState.commentsHref">
                <template #leading><MenuItemIcon icon="speech" /></template>
                {{ textPart.title }}
                <template v-if="textPart.count > 0" #trailing>{{ textPart.count }}</template>
            </MenuItem>
        </template>
        <MenuItem :href="pageState.historyHref">
            <template #leading><MenuItemIcon icon="clock" /></template>
            {{ translate("core.frontend.editor.history") }}
        </MenuItem>
        <MenuItem :href="pageState.editHref">
            <template #leading><MenuItemIcon icon="pencil" /></template>
            {{ translate("books.frontend.page.edit") }}
        </MenuItem>
        <MenuSeparator />
        <MenuItem @click="reading?.openSearch()">
            <template #leading><MenuItemIcon icon="search" /></template>
            {{ translate("books.frontend.page.search") }}
        </MenuItem>
        <MenuItem @click="reading?.editContents()">
            <template #leading><MenuItemIcon icon="sequence" /></template>
            {{ translate("core.frontend.reading.edit_contents") }}
        </MenuItem>
        <MenuItem @click="copy(link)">
            <template #leading><MenuItemIcon icon="copy" /></template>
            {{ translate("books.frontend.page.copy_link") }}
        </MenuItem>
        <MenuSeparator />
        <MenuItem danger @click="choose(pageState.deleteAction)">
            <template #leading><MenuItemIcon icon="trash" /></template>
            {{ translate("books.frontend.page.delete_book") }}
        </MenuItem>
    </Menu>
</template>
