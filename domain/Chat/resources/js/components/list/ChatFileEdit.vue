<script setup lang="ts">
import { computed } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { LineLook } from "@components/code/lineLook";
import type { ChatFileEditData } from "@generated/types/chat";

/**
 * The lines of one edit in the colours of their file, with recorded context in the whole file view. Each line is as wide
 * as the longest one, so its tint goes on while the reader scrolls sideways.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    edit: ChatFileEditData;
    path: string;
    showsWholeFile: boolean;
}>();

// ----------[ Computed ]----------

const shownEntries = computed(() => {
    const entries = props.edit.entries;

    return props.showsWholeFile ? entries : entries.filter((entry) => entry.type !== "context");
});

const code = computed(() => shownEntries.value.map((entry) => entry.text).join("\n"));
const looks = computed(() => new Map(shownEntries.value.map((entry, index) => [index + 1, lookOf(entry.type)])));

// ----------[ Methods ]----------

function lookOf(type: string): LineLook {
    if (type === "add") return { tone: "added", sign: "+" };
    if (type === "del") return { tone: "removed", sign: "-" };

    return { tone: "quiet", sign: " " };
}
</script>

<template>
    <li class="min-w-0 border-b border-line" data-chat-file-edit>
        <CodeLines
            class="py-1 text-[11.5px] leading-[1.6] [--code-end:0.75rem] [--code-start:0.75rem]"
            :code="code"
            :file-name="path"
            :looks="looks"
        />
    </li>
</template>
