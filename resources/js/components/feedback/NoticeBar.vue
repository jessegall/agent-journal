<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A bar across the whole page that says what keeps it from working now and what to do, in amber, with the
 * button that does it in its slot. On a narrow page that stands under the words, in line with them.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div
        role="status"
        class="@container flex flex-none items-baseline gap-2.5 border-b border-border-2 bg-bg-2 px-4 py-2 text-small text-text"
        data-notice-bar
    >
        <span class="relative top-[3px] flex flex-none text-tone-warn"><Icon name="help" :size="16" /></span>
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2.5 gap-y-1">
            <span class="min-w-0">{{ text }}</span>
            <slot />
        </div>
    </div>
</template>
