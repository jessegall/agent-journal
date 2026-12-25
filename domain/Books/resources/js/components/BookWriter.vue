<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { BookWriterData } from "@generated/types/books";

/**
 * Who writes a book, and that somebody is writing in it now.
 */

// ----------[ Setup ]----------

defineProps<{
    writer: BookWriterData;
}>();
</script>

<template>
    <span class="inline-flex min-w-0 items-center gap-1.5" data-book-writer>
        <template v-if="writer.mark">
            <DriverIcon :mark="writer.mark" :size="14" />
        </template>
        <template v-else>
            <Icon name="user" :size="14" class="flex-none text-text-2" />
        </template>
        <span class="min-w-0 truncate">{{ writer.name }}</span>
        <template v-if="writer.isWriting">
            <span class="flex-none text-status-working">{{ translate("books.frontend.status.writing") }}</span>
        </template>
    </span>
</template>
