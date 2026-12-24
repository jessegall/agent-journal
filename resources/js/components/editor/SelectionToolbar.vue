<script setup lang="ts">
import type { Editor } from "@tiptap/core";
import { nextTick, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import { wordsBetween } from "@shared/markedWords";
import type { QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { blockOf, PLAIN_TEXT, TEXT_BLOCKS } from "./textBlocks";
import { TEXT_MARKS, type TextMark } from "./textMarks";

/**
 * Stands over the words you chose, with what you can do to them. It comes once the choice stands still and goes as soon as
 * you type.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editor: Editor;
    quoteLabel?: string;
}>();

defineSlots<{
    offers?: (props: { words: string; hide: () => void }) => unknown;
}>();

const emit = defineEmits<{
    quote: [words: QuotedWords];
}>();

const BLOCK_CHOICES = [PLAIN_TEXT, ...TEXT_BLOCKS.filter((block) => block.isActive)].map((block) => ({
    value: block.key,
    label: block.label,
}));

const STILL = 100;
const ABOVE = 44;
const HALF_WIDTH = 130;

// ----------[ State ]----------

const isShown = ref(false);
const isLinking = ref(false);
const address = ref("");
const linkField = ref<HTMLInputElement | null>(null);
const position = reactive({ left: "0px", top: "0px" });
const active = ref<string[]>([]);
const words = ref("");
const block = ref(PLAIN_TEXT.key);
let waiting: ReturnType<typeof setTimeout> | undefined;

// ----------[ Lifecycle ]----------

onMounted(() => {
    props.editor.on("selectionUpdate", waitForStill);
    props.editor.on("transaction", readMarks);
    props.editor.on("update", hide);
    props.editor.view.dom.addEventListener("keydown", pressKey);
});

onBeforeUnmount(() => {
    clearTimeout(waiting);

    if (props.editor.isDestroyed) return;

    props.editor.off("selectionUpdate", waitForStill);
    props.editor.off("transaction", readMarks);
    props.editor.off("update", hide);
    props.editor.view.dom.removeEventListener("keydown", pressKey);
});

// ----------[ Methods ]----------

function waitForStill(): void {
    hide();
    waiting = setTimeout(show, STILL);
}

function show(): void {
    const { from, to, empty } = props.editor.state.selection;

    if (empty || !props.editor.isEditable || props.editor.isActive("codeBlock")) return;

    const first = props.editor.view.coordsAtPos(from);
    const last = props.editor.view.coordsAtPos(to);
    const middle = first.top === last.top ? (first.left + last.left) / 2 : first.left + HALF_WIDTH;
    const left = Math.min(Math.max(middle - HALF_WIDTH, 8), window.innerWidth - 2 * HALF_WIDTH - 8);

    words.value = props.editor.state.doc.textBetween(from, to, "\n");
    position.left = `${left}px`;
    position.top = `${Math.max(first.top - ABOVE, 8)}px`;
    isShown.value = true;
}

function hide(): void {
    clearTimeout(waiting);
    isShown.value = false;
    isLinking.value = false;
}

function readMarks(): void {
    active.value = [...TEXT_MARKS.map((mark) => mark.name), "link"].filter((name) => props.editor.isActive(name));
    block.value = blockOf(props.editor).key;
}

function toggle(mark: TextMark): void {
    props.editor.chain().focus().toggleMark(mark.name).run();
    show();
}

function setBlock(key: string): void {
    const chosen = TEXT_BLOCKS.find((candidate) => candidate.key === key) ?? PLAIN_TEXT;

    chosen.insert(props.editor.chain().focus().clearNodes()).run();
    show();
}

function quote(): void {
    const { from, to } = props.editor.state.selection;

    const chosen = wordsBetween(props.editor.state.doc, from, to);

    if (chosen !== null) emit("quote", chosen);

    hide();
}

async function openLinkField(): Promise<void> {
    if (props.editor.isActive("link")) {
        props.editor.chain().focus().unsetLink().run();

        return;
    }

    address.value = "";
    isLinking.value = true;

    await nextTick();
    linkField.value?.focus();
}

function setLink(): void {
    const written = address.value.trim();

    if (written !== "") props.editor.chain().focus().setLink({ href: written }).run();

    hide();
}

function leaveLink(): void {
    isLinking.value = false;
    props.editor.commands.focus();
}

function pressKey(event: KeyboardEvent): void {
    if (!(event.metaKey || event.ctrlKey) || props.editor.state.selection.empty) return;

    const isLink = event.key === "k";
    const isQuote = event.code === "KeyM" && event.altKey && props.quoteLabel;

    if (!isLink && !isQuote) return;

    event.preventDefault();
    event.stopPropagation();

    if (isQuote) return quote();

    show();
    void openLinkField();
}
</script>

<template>
    <Transition enter-active-class="transition-opacity duration-120" enter-from-class="opacity-0">
        <div
            v-if="isShown"
            role="toolbar"
            :aria-label="translate('core.frontend.editor.marks.label')"
            class="fixed z-(--z-menu) flex max-[760px]:hidden items-center gap-0.5 rounded-[10px] border border-border-2 bg-raised p-1 shadow-pop"
            :style="position"
            data-selection-toolbar
        >
            <template v-if="isLinking">
                <input
                    ref="linkField"
                    v-model="address"
                    :placeholder="translate('core.frontend.editor.marks.paste_link')"
                    :aria-label="translate('core.frontend.editor.marks.link')"
                    class="h-7 w-60 bg-transparent px-2 text-field text-text outline-none placeholder:text-text-4"
                    @keydown.enter.prevent="setLink"
                    @keydown.esc.prevent.stop="leaveLink"
                />
            </template>
            <template v-else>
                <QuietSelect
                    :model-value="block"
                    :label="translate('core.frontend.editor.blocks.change')"
                    :options="BLOCK_CHOICES"
                    class="mr-0.5"
                    @update:model-value="setBlock"
                />
                <span class="mx-1 h-4 w-px flex-none bg-line" />
                <template v-for="mark in TEXT_MARKS" :key="mark.name">
                    <IconButton
                        :icon="mark.icon"
                        size="lg"
                        :label="mark.label"
                        :pressed="active.includes(mark.name)"
                        @mousedown.prevent
                        @click="toggle(mark)"
                    />
                </template>
                <IconButton
                    icon="link"
                    size="lg"
                    :label="translate('core.frontend.editor.marks.link')"
                    :pressed="active.includes('link')"
                    @mousedown.prevent
                    @click="openLinkField"
                />
                <template v-if="quoteLabel">
                    <IconButton icon="speech" size="lg" :label="quoteLabel" @mousedown.prevent @click="quote" />
                </template>
                <slot name="offers" :words="words" :hide="hide" />
            </template>
        </div>
    </Transition>
</template>
