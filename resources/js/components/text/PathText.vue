<script setup lang="ts">
import { computed } from "vue";

/**
 * A path on one line whose start gives way where it does not fit, so its last folder always shows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
}>();

// ----------[ Computed ]----------

const lastSlash = computed(() => Math.max(props.path.lastIndexOf("/"), 0));
</script>

<template>
    <span class="flex min-w-0" :title="path">
        <span class="truncate">{{ path.slice(0, lastSlash) }}</span>
        <span class="max-w-full shrink-0 truncate">{{ path.slice(lastSlash) }}</span>
    </span>
</template>
