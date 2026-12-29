<script setup lang="ts">
import { computed } from "vue";
import type { ChatFileEditData } from "@generated/types/chat";

/**
 * The lines of one edit, with recorded context in the whole file view. Each line is as wide as the longest one, so its
 * colour goes on while the reader scrolls sideways.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    edit: ChatFileEditData;
    showsWholeFile: boolean;
}>();

// ----------[ Computed ]----------

const shownEntries = computed(() => {
    const entries = props.edit.entries;

    return props.showsWholeFile ? entries : entries.filter((entry) => entry.type !== "context");
});

// ----------[ Methods ]----------

function itemClass(type: string): string {
    if (type === "add") return "bg-tone-good/10 text-tone-good";
    if (type === "del") return "bg-danger/10 text-danger";

    return "text-text-3";
}

function itemSign(type: string): string {
    if (type === "add") return "+";
    if (type === "del") return "-";

    return " ";
}
</script>

<template>
    <li class="min-w-0 border-b border-line bg-bg" data-chat-file-edit>
        <pre
            class="overflow-x-auto py-1 font-mono text-[11.5px] leading-[1.6]"
        ><span class="block w-max min-w-full"><template
            v-for="(row, index) in shownEntries"
            :key="index"
        ><span class="block px-3 whitespace-pre" :class="itemClass(row.type)" data-chat-diff-row v-text="`${itemSign(row.type)} ${row.text}`" /></template></span></pre>
    </li>
</template>
