<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A bar across the whole page that says what keeps it from working now and what to do, in amber, with the
 * button that does it in its slot.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div
        role="status"
        class="flex flex-none items-center gap-2.5 border-b border-border-2 bg-bg-2 px-4 py-2 text-small text-text"
        data-notice-bar
    >
        <span class="flex flex-none text-tone-warn"><Icon name="help" :size="16" /></span>
        <span class="min-w-0">{{ text }}</span>
        <slot />
    </div>
</template>
