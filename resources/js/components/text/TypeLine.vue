<script setup lang="ts">
import PathText from "@components/text/PathText.vue";

/**
 * A second line of two parts: what something is, never cut, then, quieter, where it is or what it holds. Without the
 * first it is a plain line.
 */

// ----------[ Setup ]----------

defineProps<{
    type?: string | null;
    text?: string | null;
}>();
</script>

<template>
    <template v-if="type">
        <span class="flex min-w-0" data-type-line>
            <span class="shrink-0 text-text">{{ type }}</span>
            <template v-if="text">
                <span class="mx-[5px] shrink-0" aria-hidden="true">·</span>
                <PathText :path="text" />
            </template>
        </span>
    </template>
    <template v-else>{{ text }}</template>
</template>
