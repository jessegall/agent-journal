<script setup lang="ts">
/**
 * A text the journal's safe Markdown renderer turned into HTML on the server, such as a report's or a revision's text.
 * Its code blocks are coloured by the language they name, in the colour scheme chosen for all code; hovering one
 * offers the choice. The choice stands beside the text, so its words are never part of the text.
 */
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import Select from "@components/form/Select.vue";
import { colorCode } from "@shared/codeColors";
import { COLOR_SCHEME_CHOICE, colorSchemes } from "@shared/colorSchemes";
import { translate } from "@shared/translate";
import { useStoredChoice } from "@shared/useStoredChoice";

// ----------[ Setup ]----------

const props = defineProps<{
    html: string;
}>();

const SCHEME_CHOICES = colorSchemes.map((scheme) => ({ value: scheme.key, label: scheme.label }));

const text = useTemplateRef<HTMLElement>("text");
const schemeKey = useStoredChoice(
    COLOR_SCHEME_CHOICE,
    colorSchemes.map((scheme) => scheme.key),
);
const hovered = ref<HTMLElement | null>(null);

// ----------[ Computed ]----------

const scheme = computed(() => colorSchemes.find((candidate) => candidate.key === schemeKey.value));

const menuPlace = computed(() => {
    const block = hovered.value;

    return block === null ? {} : { top: `${block.offsetTop + 6}px`, right: "6px" };
});

// ----------[ Handlers ]----------

function onPointerOver(event: PointerEvent): void {
    const block = (event.target as Element | null)?.closest("pre") ?? null;

    if (block !== null && text.value?.contains(block)) hovered.value = block as HTMLElement;
}

// ----------[ Lifecycle ]----------

function paintBlocks(): void {
    const variables = scheme.value?.variables ?? {};

    for (const block of text.value?.querySelectorAll<HTMLElement>("pre:has(> code[data-colored])") ?? []) {
        block.removeAttribute("style");
        block.toggleAttribute("data-scheme", Object.keys(variables).length > 0);

        for (const [name, value] of Object.entries(variables)) block.style.setProperty(name, value);
    }
}

async function colorText(): Promise<void> {
    if (text.value === null) return;

    await colorCode(text.value);
    paintBlocks();
}

onMounted(colorText);
watch(
    () => props.html,
    () => nextTick(colorText),
);
watch(scheme, paintBlocks);
</script>

<template>
    <div class="group/text relative" @pointerover="onPointerOver">
        <div ref="text" class="rich-text [overflow-wrap:anywhere]" v-html="html" />
        <Select
            v-if="hovered !== null"
            v-model="schemeKey"
            class="absolute w-36 opacity-0 transition-opacity group-hover/text:opacity-100 focus-within:opacity-100"
            :style="menuPlace"
            :options="SCHEME_CHOICES"
            :aria-label="translate('core.frontend.text.rich_text.code_colors')"
            narrow
            size="small"
        />
    </div>
</template>
