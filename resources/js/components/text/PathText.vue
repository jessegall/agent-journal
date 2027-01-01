<script setup lang="ts">
import { computed } from "vue";
import { withMarkedTurns } from "@shared/turningSigns";

/**
 * A path on one line whose start gives way where it does not fit, so the name it ends in always shows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
    isSpaced?: boolean;
    folderClass?: string;
    nameClass?: string;
}>();

// ----------[ Computed ]----------

const marked = computed(() => withMarkedTurns(props.path));
const lastSlash = computed(() => marked.value.lastIndexOf("/"));
const slash = computed(() => (props.isSpaced ? "\u00a0/\u00a0" : "/"));
const folder = computed(() => marked.value.slice(0, Math.max(lastSlash.value, 0)).replaceAll("/", slash.value));
const separator = computed(() => (lastSlash.value < 0 ? "" : slash.value));
const name = computed(() => marked.value.slice(lastSlash.value + 1));
</script>

<template>
    <span class="flex min-w-0" :title="marked">
        <span class="truncate" :class="folderClass">{{ folder }}</span>
        <span class="max-w-full shrink-0 truncate" :class="nameClass">
            <span :class="folderClass">{{ separator }}</span>
            <span>{{ name }}</span>
        </span>
    </span>
</template>
