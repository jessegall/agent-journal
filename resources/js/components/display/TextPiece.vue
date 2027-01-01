<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import LoadingBar from "@components/feedback/LoadingBar.vue";

/**
 * One piece of text in a framed list item: its name with a few notes beside it, such as where it comes from and its
 * size, above the text, which scrolls when long. A folding one shows its text only while open, and a loading bar until
 * the text is there.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    notes: readonly string[];
    text?: string;
    isMono?: boolean;
    isFolding?: boolean;
    isOpen?: boolean;
}>();

const emit = defineEmits<{
    toggle: [];
}>();
</script>

<template>
    <li class="rounded-field border border-line" data-text-piece>
        <component
            :is="isFolding ? BaseButton : 'p'"
            class="flex w-full items-center gap-3 px-3 py-2 text-left text-small"
            :class="[isFolding && 'cursor-pointer', (!isFolding || isOpen) && 'border-b border-line']"
            :aria-expanded="isFolding ? Boolean(isOpen) : undefined"
            data-text-piece-label
            @click="isFolding && emit('toggle')"
        >
            <span class="flex-1 text-text" :class="{ 'font-mono': isMono }" v-text="label" />
            <template v-for="(note, index) in notes" :key="index">
                <span class="text-text-3">{{ note }}</span>
            </template>
        </component>
        <template v-if="!isFolding || isOpen">
            <template v-if="typeof text === 'string'">
                <pre
                    class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2"
                    v-text="text"
                />
            </template>
            <template v-else>
                <div class="relative h-0.5">
                    <LoadingBar is-loading />
                </div>
            </template>
        </template>
    </li>
</template>
