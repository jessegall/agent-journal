<script setup lang="ts">
import { computed, nextTick, onMounted, useTemplateRef, watch } from "vue";
import type { OpenFindingData } from "@generated/types/plugins";
import { useColoredCode } from "../../composables/coloredCode";

/**
 * The code of a file at the line of the open finding, which is marked, as are the lines of the others: a dot for one in
 * the list, a ring for one of another rule. A strip beside it shows where they are in the file.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: OpenFindingData;
    text: string | null;
}>();

const LINE_HEIGHT = 20;

// ----------[ State ]----------

const scroller = useTemplateRef<HTMLElement>("scroller");

// ----------[ Composables ]----------

const lines = useColoredCode(
    () => props.text ?? props.open.text ?? "",
    () => props.open.path,
);

// ----------[ Computed ]----------

const firstLine = computed(() => (props.text === null ? props.open.line : 1));
const count = computed(() => (props.text === null ? 1 : lines.value.length));

const marks = computed(() => {
    const byLine = new Map<number, boolean>();

    for (const mark of props.open.marks) {
        byLine.set(mark.line, mark.isListed || byLine.get(mark.line) === true);
    }

    return byLine;
});

const strip = computed(() =>
    [...marks.value.keys()].map((line) => ({
        line,
        top: `${Math.min(100, ((line - 0.5) / Math.max(1, count.value)) * 100)}%`,
    })),
);

// ----------[ Watchers ]----------

watch(() => [props.open.id, count.value], showLine);

// ----------[ Lifecycle ]----------

onMounted(showLine);

// ----------[ Methods ]----------

async function showLine(): Promise<void> {
    await nextTick();
    const area = scroller.value;
    if (area === null || props.text === null) return;

    area.scrollTop = props.open.line * LINE_HEIGHT - area.clientHeight / 2;
}
</script>

<template>
    <div class="relative flex min-h-0 min-w-0 flex-1 bg-code-bg" data-finding-code>
        <pre
            ref="scroller"
            tabindex="0"
            :aria-label="open.path"
            class="m-0 min-h-0 min-w-0 flex-1 overflow-auto py-2 font-mono text-small leading-5 text-text outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        ><code class="block w-max min-w-full"><template v-for="(pieces, index) in lines" :key="index"><span
            class="relative block h-5 pr-6 pl-10 whitespace-pre sm:pl-13"
            :class="{ 'bg-tone-warn/20': index + firstLine === open.line }"
            :data-line="index + firstLine"
            :data-finding-open-line="index + firstLine === open.line || undefined"
        ><template v-if="marks.has(index + firstLine)"><span
                class="absolute top-1.75 left-1.25 size-1.5 rounded-full border border-tone-warn sm:left-2.25"
                :class="{ 'bg-tone-warn': marks.get(index + firstLine) }"
                :data-finding-dot="marks.get(index + firstLine) ? 'listed' : 'other'"
            /></template><span
                class="absolute top-0 left-0 w-8 text-right select-none sm:w-9.5"
                :class="index + firstLine === open.line ? 'text-tone-warn' : 'text-text-3'"
            >{{ index + firstLine }}</span><template v-for="(piece, position) in pieces" :key="position"><span
                :class="piece.classes"
            >{{ piece.text }}</span></template></span></template></code></pre>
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
