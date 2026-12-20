<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The tick at the end of the chosen item; an item that is not chosen keeps the room for it.
 */

// ----------[ Setup ]----------

defineProps<{
    isChosen: boolean;
}>();
</script>

<template>
    <span class="flex size-3.5 shrink-0 text-text-3">
        <template v-if="isChosen"><Icon name="tick" :size="14" /></template>
    </span>
</template>
