<script setup lang="ts">
import { computed, nextTick, onMounted, onScopeDispose, shallowRef, useTemplateRef, watch } from "vue";
import { coloredLines, languageOfFile, plainLines, type CodePiece } from "@shared/codeColors";
import type { LineLook } from "./lineLook";

/**
 * Code to read, in the colours of the chosen theme: its lines, numbered when it starts at a line, each with the look
 * it is given. Its text is the code itself, so copying and quoting keep it; numbers and signs are drawn beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
    /** The name of the grammar that colours it, which the ending of the file name gives otherwise. */
    language?: string | null;
    fileName?: string;
    firstLine?: number | null;
    /** How each line looks, by its number, or counted from 1 without numbers. */
    looks?: ReadonlyMap<number, LineLook>;
    focusLine?: number | null;
    isWrapped?: boolean;
}>();

/** A file longer than this stays plain, as colouring it would hold up the page. */
const LONGEST_COLOURED = 200_000;

// ----------[ State ]----------

const box = useTemplateRef<HTMLElement>("box");
const pieces = shallowRef<CodePiece[][]>(plainLines(props.code));
let isGone = false;

// ----------[ Computed ]----------

const start = computed(() => props.firstLine ?? 1);

const lines = computed(() =>
    pieces.value.map((parts, index) => ({
        number: index + start.value,
        parts,
        look: props.looks?.get(index + start.value),
        ends: index === pieces.value.length - 1 ? "" : "\n",
    })),
);

// ----------[ Watchers ]----------

watch(() => [props.code, props.language, props.fileName], colour, { immediate: true });
watch(() => [props.focusLine, props.code], showFocus);

// ----------[ Lifecycle ]----------

onMounted(showFocus);
onScopeDispose(() => (isGone = true));

// ----------[ Methods ]----------

async function colour(): Promise<void> {
    const code = props.code;
    const language = props.language ?? languageOfFile(props.fileName ?? "");
    pieces.value = plainLines(code);

    if (code.length > LONGEST_COLOURED || language === "") return;

    const coloured = await coloredLines(code, language);

    if (!isGone && code === props.code) pieces.value = coloured;
}

/** Brings the line to focus on into the middle of the box. */
async function showFocus(): Promise<void> {
    await nextTick();

    const area = box.value;
    const line = area?.querySelector<HTMLElement>(`[data-line="${props.focusLine}"]`);

    if (area && line) area.scrollTop = line.offsetTop - area.clientHeight / 2;
}

// ----------[ Exports ]----------

defineExpose({ showFocus });
</script>

<template>
    <pre
        ref="box"
        class="code-lines"
        :class="{ 'code-lines-wrapped': isWrapped }"
    ><code><template v-for="line in lines" :key="line.number"><span
       
       
        class="code-line"
        data-code-line
        :data-line="line.number"
        :data-number="firstLine == null ? undefined : line.number"
        :data-tone="line.look?.tone"
        :data-sign="line.look?.sign"
    ><template v-if="line.look?.dot"><i class="code-dot" :data-dot="line.look.dot" /></template><template v-for="(part, position) in line.parts" :key="position"><span
       
       
        :class="part.classes || undefined"
    >{{ part.text }}</span></template>{{ line.ends }}</span></template></code></pre>
</template>
