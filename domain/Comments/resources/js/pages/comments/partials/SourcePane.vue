<script setup lang="ts">
import CodeBlock from "@components/Text/CodeBlock.vue";
import Stack from "@components/layout/Stack.vue";
import { useHostKey } from "@shared/hostKey";
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import type { TextExcerpt } from "@shared/CoreTypes";
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";
import { describeRange, quoteIn, type TextRangeChoice } from "@domain/comments/components/Text/textRange";
import HintText from "@components/Text/HintText.vue";

/**
 * A window of a record's source text at one pinned version, with its real line numbers. The reader selects exact
 * text in it, or types a span of lines, and confirms the place before it is used; nothing is searched for.
 */
const props = defineProps<{
    target: string;
    version: string;
    firstLine: number;
    lastLine: number;
    found?: TextExcerpt;
}>();
const hostKey = useHostKey();

const emit = defineEmits<{ choose: [range: TextRangeChoice]; close: [] }>();

const piece = ref<TextExcerpt | null>(null);
const failure = ref("");
const lines = computed(() => (piece.value === null ? [] : piece.value.text.split("\n")));
const selected = ref<TextRangeChoice | null>(null);
const typedFirst = ref(String(props.firstLine));
const typedLast = ref(String(props.lastLine));
const hasMarkdown = computed(() => selected.value?.type === "quote" && /[*_`[\]]/.test(selected.value.quote));

// The record page answers the lines it was asked for beside the record.
watch(
    () => props.found,
    (found) => {
        if (found !== undefined) {
            piece.value = found;
        }
    },
    { immediate: true },
);

onMounted(() => {
    router.reload({
        only: [hostKey],
        data: {
            textVersion: props.version,
            firstLine: props.firstLine,
            lastLine: props.lastLine,
        },
        onError: (errors) => (failure.value = Object.values(errors)[0] ?? "The text could not be read."),
    });
});

/**
 * The line and character a DOM position stands for, read from the line element it sits in.
 */
function positionOf(node: Node, offset: number): { line: number; character: number } | null {
    const element = node instanceof HTMLElement ? node : node.parentElement;
    const lineElement = element?.closest<HTMLElement>("[data-line]");

    return lineElement ? { line: Number(lineElement.dataset.line), character: offset } : null;
}

function takeSelection(): void {
    const selection = window.getSelection();

    if (
        piece.value === null ||
        selection === null ||
        selection.isCollapsed ||
        selection.anchorNode === null ||
        selection.focusNode === null
    ) {
        return;
    }

    const ends = [
        positionOf(selection.anchorNode, selection.anchorOffset),
        positionOf(selection.focusNode, selection.focusOffset),
    ];

    if (ends[0] === null || ends[1] === null) {
        return;
    }

    const [start, end] =
        ends[0].line < ends[1].line || (ends[0].line === ends[1].line && ends[0].character <= ends[1].character)
            ? [ends[0], ends[1]]
            : [ends[1], ends[0]];
    selected.value = quoteIn(lines.value, piece.value.firstLine, start, end, props.version);
}

function takeLines(): void {
    selected.value = {
        type: "lines",
        version: props.version,
        firstLine: Math.min(Number(typedFirst.value), Number(typedLast.value)),
        lastLine: Math.max(Number(typedFirst.value), Number(typedLast.value)),
    };
}

function confirm(): void {
    if (selected.value !== null) {
        emit("choose", selected.value);
    }
}
</script>

<template>
    <Stack aria-label="Source text" as="section">
        <HintText>Version {{ version }}, lines {{ firstLine }}–{{ lastLine }}</HintText>
        <template v-if="failure">
            <p class="text-small text-warn">
                {{ failure }} Choose fewer lines, or comment on the lines instead of a quote.
            </p>
        </template>
        <CodeBlock
           
            tabindex="0"
            @mouseup="takeSelection"
            @keyup="takeSelection"><template v-for="(line, index) in lines" :key="index"><span class="text-text-3 tabular-nums select-none">{{ String((piece?.firstLine ?? 0) + index).padStart(4, ' ') }}  </span><span :data-line="(piece?.firstLine ?? 0) + index">{{ line }}</span>
</template></CodeBlock>
        <div class="flex flex-wrap items-center gap-2">
            <label class="text-small"
                >From line <Input v-model="typedFirst" type="number" class="w-20" :min="firstLine" :max="lastLine"
            /></label>
            <label class="text-small"
                >to <Input v-model="typedLast" type="number" class="w-20" :min="firstLine" :max="lastLine"
            /></label>
            <Button @click="takeLines">Use these lines</Button>
            <Button variant="primary" :disabled="selected === null" @click="confirm">Comment on this</Button>
            <Button @click="emit('close')">Cancel</Button>
        </div>
        <p class="text-small text-text-3" aria-live="polite">
            <template v-if="selected">Chosen: {{ describeRange(selected) }}.</template>
        </p>
        <template v-if="hasMarkdown">
            <HintText>
                The source holds Markdown marks (such as ** or a link) that the page shows as formatting.
            </HintText>
        </template>
    </Stack>
</template>
