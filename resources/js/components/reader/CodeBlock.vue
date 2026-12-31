<script setup lang="ts">
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import CopyButton from "@components/button/CopyButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { CodeBlockData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * One code block of a text, coloured by the language it names, under a bar with that language and Copy; the dots stand
 * there once its menu holds more than Copy. Code of a file that says where it starts is numbered, and folds past six
 * lines.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: CodeBlockData;
    isWrapped?: boolean;
}>();

const FOLDED_LINES = 6;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const blockTarget = useMenuTarget(() => ({
    key: props.block.menu.key,
    subject: props.block.key,
    menu: props.block.menu,
}));

// ----------[ Computed ]----------

const hasMoreActions = computed(() => props.block.menu.groups.flatMap((group) => group.items).length > 1);
const firstLine = computed(() => props.block.firstLine);
const whole = computed(() => (firstLine.value === null ? props.block.code : props.block.code.replace(/\n$/, "")));
const lines = computed(() => whole.value.split("\n"));
const isLong = computed(() => firstLine.value !== null && lines.value.length > FOLDED_LINES);

const shown = computed(() =>
    isLong.value && !isOpen.value ? lines.value.slice(0, FOLDED_LINES).join("\n") : whole.value,
);
</script>

<template>
    <div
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
        <CodeLines
            class="rounded-b-md bg-transparent! px-3 py-2 text-[12px] leading-[1.6]"
            :is-wrapped="isWrapped"
            :code="shown"
            :first-line="firstLine"
            :language="block.language"
        />
        <template v-if="isLong">
            <GhostButton size="small" class="m-1" :aria-expanded="isOpen" data-code-fold @click="isOpen = !isOpen">
                {{ translate(`core.frontend.text.folded_text.${isOpen ? "show_less" : "show_all"}`) }}
            </GhostButton>
        </template>
    </div>
</template>
