<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * The last line of a group on a list page that does not show all it holds, in the column of the names: a press shows more.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();
</script>

<template>
    <BaseButton
        class="flex h-10 w-full items-center rounded-field pl-12.5 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:h-12"
        data-show-more
    >
        {{ label }}
    </BaseButton>
</template>
