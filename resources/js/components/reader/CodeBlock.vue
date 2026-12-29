<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ColoredCode from "@components/text/ColoredCode.vue";
import type { CodeBlockData } from "@/generated/types/core";
import { useCodeColoring, useCodeScheme } from "@shared/useCodeColors";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * One code block of a text, coloured by the language it names, under a bar with that language and Copy; the dots stand
 * there once its menu holds more than Copy.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: CodeBlockData;
    isWrapped?: boolean;
}>();

// ----------[ State ]----------

const element = useTemplateRef<HTMLElement>("element");

// ----------[ Composables ]----------

const blockTarget = useMenuTarget(() => ({
    key: props.block.menu.key,
    subject: props.block.key,
    menu: props.block.menu,
}));

// ----------[ Computed ]----------

const hasMoreActions = computed(() => props.block.menu.groups.flatMap((group) => group.items).length > 1);

// ----------[ Lifecycle ]----------

useCodeScheme(() => element.value);

useCodeColoring(
    () => element.value,
    () => props.block.code,
);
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
                <CopyButton :text="block.code" />
                <template v-if="hasMoreActions">
                    <ItemMenuButton
                        :mark="blockTarget.mark"
                        :subject="block.language ?? block.key"
                        :menu="block.menu"
                    />
                </template>
            </span>
        </div>
        <ColoredCode
            class="px-3 py-2 text-[12px] leading-[1.6]"
            :class="{ 'wrap-anywhere whitespace-pre-wrap': isWrapped }"
            :code="block.code"
            :language="block.language"
        />
    </div>
</template>
