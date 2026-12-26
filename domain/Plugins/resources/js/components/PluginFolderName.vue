<script setup lang="ts">
import { computed } from "vue";
import { folderName, isWholeProject } from "../composables/folderNames";

/**
 * A folder, a file or a pattern as it is written, with what many share at its start quiet: the folders above it, or every
 * place. The whole project stands in words.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pattern: string;
    isQuiet?: boolean;
}>();

const EVERY_PLACE = "**/";

// ----------[ Computed ]----------

const nameStart = computed(() =>
    props.pattern.startsWith(EVERY_PLACE) ? EVERY_PLACE.length : props.pattern.lastIndexOf("/") + 1,
);
</script>

<template>
    <span
        class="wrap-anywhere"
        :class="[isQuiet ? 'text-text-4' : 'text-text', { 'font-mono': !isWholeProject(pattern) }]"
    >
        <span :class="{ 'text-text-3': !isQuiet }">{{ pattern.slice(0, nameStart) }}</span>
        <span>{{ folderName(pattern).slice(nameStart) }}</span>
    </span>
</template>
