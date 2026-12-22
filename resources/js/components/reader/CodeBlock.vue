<script setup lang="ts">
import { useTemplateRef } from "vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import Select from "@components/form/Select.vue";
import type { CodeBlockData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { COLOR_SCHEME_CHOICES, useCodeColoring, useCodeScheme } from "@shared/useCodeColors";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * One code block of a text, coloured by the language it names, with the colour scheme and the dots of the menu that
 * copies it on hover; its code stays selectable.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: CodeBlockData;
}>();

const element = useTemplateRef<HTMLElement>("element");

// ----------[ Composables ]----------

useCodeColoring(
    () => element.value,
    () => props.block.code,
);

const schemeKey = useCodeScheme(() => element.value);

const blockTarget = useMenuTarget(() => ({
    key: props.block.menu.key,
    subject: props.block.key,
    menu: props.block.menu,
}));
</script>

<template>
    <div ref="element" class="group/code relative my-2" :data-context-menu="blockTarget.mark" data-code-block>
        <pre
            class="overflow-x-auto rounded-md bg-(--scheme-code-bg,var(--color-bg-2)) px-3 py-2 font-mono text-[12px] leading-[1.6] text-(--scheme-code-text,inherit)"
        ><code :class="block.language ? `language-${block.language}` : undefined" v-text="block.code" /></pre>
        <span
            class="absolute top-1 right-1 hidden items-center gap-1 group-focus-within/code:inline-flex group-hover/code:inline-flex pointer-coarse:inline-flex"
        >
            <Select
                v-if="block.language"
                v-model="schemeKey"
                class="w-36"
                :options="COLOR_SCHEME_CHOICES"
                :aria-label="translate('core.frontend.text.code_text.code_colors')"
                narrow
                size="small"
            />
            <ItemMenuButton
                :mark="blockTarget.mark"
                :subject="block.menu.groups[0]?.items[0]?.label ?? block.key"
                :menu="block.menu"
            />
        </span>
    </div>
</template>
