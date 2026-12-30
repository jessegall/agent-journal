<script setup lang="ts">
import { computed, onMounted, useTemplateRef, watch } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { LineLook } from "@components/code/lineLook";
import type { OpenFindingData } from "@generated/types/plugins";

/**
 * The code of a file at the line of the open finding, which is marked, as are the lines of the others: a dot for one in
 * the list, a ring for one of another rule. A strip beside it shows where they are in the file.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: OpenFindingData;
    text: string | null;
}>();

// ----------[ State ]----------

const lines = useTemplateRef<InstanceType<typeof CodeLines>>("lines");

// ----------[ Computed ]----------

const code = computed(() => props.text ?? props.open.text ?? "");
const firstLine = computed(() => (props.text === null ? props.open.line : 1));
const count = computed(() => (props.text === null ? 1 : code.value.split("\n").length));

const marks = computed(() => {
    const byLine = new Map<number, boolean>();

    for (const mark of props.open.marks) {
        byLine.set(mark.line, mark.isListed || byLine.get(mark.line) === true);
    }

    return byLine;
});

const looks = computed(() => {
    const byLine = new Map<number, LineLook>();

    for (const [line, isListed] of marks.value) byLine.set(line, { dot: isListed ? "full" : "ring" });

    byLine.set(props.open.line, { ...byLine.get(props.open.line), tone: "open" });

    return byLine;
});

const strip = computed(() =>
    [...marks.value.keys()].map((line) => ({
        line,
        top: `${Math.min(100, ((line - 0.5) / Math.max(1, count.value)) * 100)}%`,
    })),
);

// ----------[ Watchers ]----------

watch(() => props.open.id, showLine);

// ----------[ Lifecycle ]----------

onMounted(showLine);

// ----------[ Methods ]----------

function showLine(): void {
    void lines.value?.showFocus();
}
</script>

<template>
    <div class="code-surface relative flex min-h-0 min-w-0 flex-1" data-finding-code>
        <CodeLines
            ref="lines"
            tabindex="0"
            :aria-label="open.path"
            class="min-h-0 min-w-0 flex-1 overflow-auto py-2 text-small leading-5 outline-none [--code-end:1.5rem] [--number-gap:0.5rem] [--number-width:2rem] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:[--number-gap:0.875rem] sm:[--number-width:2.375rem]"
            :code="code"
            :file-name="open.path"
            :first-line="firstLine"
            :looks="looks"
            :focus-line="text === null ? null : open.line"
        />
        <template v-if="text">
            <div
                aria-hidden="true"
                class="relative w-3 flex-none border-l border-line max-sm:hidden"
                data-finding-strip
            >
                <template v-for="mark in strip" :key="mark.line">
                    <span
                        class="absolute inset-x-0.5 h-0.5 rounded-[1px] bg-tone-warn"
                        :class="mark.line === open.line ? '-mt-px h-1!' : 'opacity-60'"
                        :style="{ top: mark.top }"
                    />
                </template>
            </div>
        </template>
    </div>
</template>
