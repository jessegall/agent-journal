<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { BookTypeData } from "@generated/types/books";

/**
 * A card of what a new book can start from, which leads to the page that makes it or is one choice of a form.
 */

// ----------[ Setup ]----------

defineProps<{
    type: BookTypeData;
    href?: string;
    isChosen?: boolean;
}>();
</script>

<template>
    <BaseButton
        :href="href"
        class="flex min-h-26.5 w-full flex-col items-start rounded-card border px-3.5 pt-3.25 pb-3 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
        :class="isChosen ? 'border-text-3 bg-sel' : 'border-border-2 hover:border-border-3 hover:bg-hover'"
        data-book-type
    >
        <Icon :name="type.icon" :size="16" class="flex-none text-text-2" />
        <span class="mt-2.5 text-body leading-5 font-medium text-text">{{ type.title }}</span>
        <span class="text-small leading-4.25 text-text-3">{{ type.line }}</span>
    </BaseButton>
</template>
