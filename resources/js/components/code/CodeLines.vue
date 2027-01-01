<script setup lang="ts">
import type { Extension } from "@codemirror/state";
import type { EditorView } from "@codemirror/view";
import {
    computed,
    defineAsyncComponent,
    nextTick,
    onMounted,
    onScopeDispose,
    shallowRef,
    useTemplateRef,
    watch,
} from "vue";
import { coloredLines, languageOfFile, plainLines, type CodePiece } from "@shared/codeColors";
import { withMarkedTurns } from "@shared/turningSigns";
import type { ChosenCode, CodeLookup, CodePlace } from "./codePlace";
import type { LineLook } from "./lineLook";

/**
 * All code on a screen, in the colours of the chosen theme: its lines, numbered when it starts at a line, each with the
 * look it is given. A whole file is numbered from 1, draws only the lines in view and can be typed in. A framed one has
 * a border of its own, where nothing around it has one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
    language?: string | null;
    fileName?: string;
    firstLine?: number | null;
    looks?: ReadonlyMap<number, LineLook>;
    focusLine?: number | null;
    isWrapped?: boolean;
    isFramed?: boolean;
    isWhole?: boolean;
    isEditable?: boolean;
    label?: string;
    extensions?: Extension;
    foldsKey?: string;
}>();

defineSlots<{
    chosen?: (props: ChosenCode) => unknown;
}>();

const emit = defineEmits<{
    ready: [view: EditorView];
    change: [text: string];
    place: [place: CodePlace];
    count: [line: number];
    lookup: [asked: CodeLookup];
}>();

const WHOLE_FILE = defineAsyncComponent(() => import("./CodeFile.vue"));
const LONGEST_COLOURED = 200_000;

// ----------[ State ]----------

const box = useTemplateRef<HTMLElement>("box");
const pieces = shallowRef<CodePiece[][]>(props.isWhole ? [] : plainLines(props.code));
let isGone = false;

// ----------[ Computed ]----------

const start = computed(() => props.firstLine ?? 1);

const lines = computed(() =>
    pieces.value.map((parts, index) => ({
        number: index + start.value,
        parts: parts.map(({ text, classes }) => ({ text: withMarkedTurns(text), classes })),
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
    if (props.isWhole) return;

    const code = props.code;
    const language = props.language ?? languageOfFile(props.fileName ?? "");
    pieces.value = plainLines(code);

    if (code.length > LONGEST_COLOURED || language === "") return;

    const coloured = await coloredLines(code, language);

    if (!isGone && code === props.code) pieces.value = coloured;
}

async function showFocus(): Promise<void> {
    await nextTick();

    const area = box.value;
    const line = area?.querySelector<HTMLElement>(`[data-line="${props.focusLine}"]`);

    if (area && line) area.scrollTop = line.offsetTop - area.clientHeight / 2;
}

// ----------[ Exports ]----------

defineExpose({
    showFocus,
});
</script>

<template>
    <template v-if="isWhole">
        <component
            :is="WHOLE_FILE"
            :code="code"
            :language="language"
            :file-name="fileName"
            :looks="looks"
            :focus-line="focusLine"
            :is-wrapped="isWrapped"
            :is-editable="isEditable"
            :label="label"
            :extensions="extensions"
            :folds-key="foldsKey"
            @ready="(view: EditorView) => emit('ready', view)"
            @change="(text: string) => emit('change', text)"
            @place="(place: CodePlace) => emit('place', place)"
            @count="(line: number) => emit('count', line)"
            @lookup="(asked: CodeLookup) => emit('lookup', asked)"
        >
            <template #chosen="chosen"><slot name="chosen" v-bind="chosen" /></template>
        </component>
    </template>
    <template v-else>
        <pre
            ref="box"
            class="code-lines"
            :class="{ 'code-lines-wrapped': isWrapped, 'code-lines-framed': isFramed }"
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
</template>
