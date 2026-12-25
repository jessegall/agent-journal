<script setup lang="ts">
import { useAppContext } from "@/framework/appContext";
import { translate } from "@shared/translate";
import type { HelpBookData } from "@generated/types/books";
import BookColumns from "./BookColumns.vue";

/**
 * The help of the journal as the last book of the list, with the version it comes with.
 */

// ----------[ Setup ]----------

defineProps<{
    help: HelpBookData;
}>();

// ----------[ Composables ]----------

const { installation } = useAppContext();
</script>

<template>
    <BookColumns
        :href="help.href"
        icon="help"
        :title="help.title"
        :line="translate('books.frontend.index.help_line')"
        :phone-line="translate('books.frontend.index.help_line')"
    >
        <template #pages>{{ help.pageCount }}</template>
        <template #end>
            <span class="@max-[860px]:hidden">{{ installation.versionLabel }}</span>
        </template>
    </BookColumns>
</template>
