<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import Select from "@components/form/Select.vue";
import type { CodeBlockData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { COLOR_SCHEME_CHOICES, useCodeColoring, useCodeScheme } from "@shared/useCodeColors";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * One code block of a text, coloured by the language it names, under a bar with that language, the colour scheme and
 * Copy; the dots stand there once its menu holds more than Copy.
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

// ----------[ Computed ]----------

const hasMoreActions = computed(() => props.block.menu.groups.flatMap((group) => group.items).length > 1);
</script>

<template>
    <div
        ref="element"
        class="my-2 rounded-md bg-(--scheme-code-bg,var(--color-bg-2)) text-(--scheme-code-text,inherit)"
        :data-context-menu="blockTarget.mark"
        data-code-block
    >
        <div class="flex h-8 items-center gap-1 border-b border-current/10 pr-1 pl-3" data-code-bar>
            <span class="min-w-0 truncate font-mono text-[11px] uppercase opacity-60" v-text="block.language" />
            <span class="ml-auto inline-flex flex-none items-center gap-1">
                <template v-if="block.language">
                    <Select
                        v-model="schemeKey"
                        class="w-36"
                        :options="COLOR_SCHEME_CHOICES"
                        :aria-label="translate('core.frontend.text.code_text.code_colors')"
                        narrow
                        size="small"
                    />
                </template>
                <CopyButton :text="block.code" />
                <template v-if="hasMoreActions">
                    <ItemMenuButton
                        :mark="blockTarget.mark"
                        :subject="block.language || block.key"
                        :menu="block.menu"
                    />
                </template>
            </span>
        </div>
        <pre
            class="overflow-x-auto border-0 bg-transparent px-3 py-2 font-mono text-[12px] leading-[1.6] text-inherit"
        ><code
            :class="block.language ? `language-${block.language}` : undefined"
            v-text="block.code"
        /></pre>
    </div>
</template>
