<script setup lang="ts">
import { computed } from "vue";
import type { ScriptVersionData } from "@generated/types/scripts";

/**
 * One version in the Versions tab: its number, who saved it and when, and, when open, its text with the lines that are
 * new against the version before it marked.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    version: ScriptVersionData;
    isOpen: boolean;
    title: string;
    currentLabel: string;
}>();

const emit = defineEmits<{
    toggle: [];
}>();

// ----------[ Computed ]----------

const lines = computed(() => {
    const before = new Set(props.version.sourceBefore.split("\n"));

    return props.version.source.split("\n").map((text) => ({ text, isChanged: !before.has(text) }));
});
</script>

<template>
    <article class="border-b border-line" :data-script-version="version.number">
        <div
            class="flex cursor-pointer items-center justify-between gap-3 px-4 py-2.5"
            role="button"
            @click="emit('toggle')"
        >
            <div class="flex min-w-0 flex-col">
                <span class="text-body font-semibold">{{ title }}</span>
                <span class="truncate text-small text-text-3">{{ version.savedBy }} · {{ version.savedAt }}</span>
            </div>
            <template v-if="version.isCurrent">
                <span class="text-small text-tone-good">{{ currentLabel }}</span>
            </template>
            <slot v-else />
        </div>
        <template v-if="isOpen">
            <pre
                class="overflow-x-auto px-4 pb-3 font-mono text-small"
            ><template v-for="(line, index) in lines" :key="index"><span :class="{ 'bg-tone-good/15': line.isChanged }" class="block" v-text="line.text || ' '" /></template></pre>
        </template>
    </article>
</template>
