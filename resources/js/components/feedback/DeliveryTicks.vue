<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * How far something you wrote has come: a clock while it waits, one tick once delivered and two once read.
 */

// ----------[ Setup ]----------

defineProps<{
    isWaiting: boolean;
    isRead: boolean;
}>();
</script>

<template>
    <span class="inline-flex items-center text-text-3" aria-hidden="true">
        <Icon :name="isWaiting ? 'clock' : 'tick'" :size="12" :class="isRead && 'text-brand'" />
        <template v-if="isRead">
            <Icon name="tick" :size="12" class="-ml-2 text-brand" />
        </template>
    </span>
</template>
