<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { CodeBlockData } from "@/generated/types/core";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * One code block of a text, drawn as it stands, with the dots of the menu that copies it; its code stays selectable.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: CodeBlockData;
}>();

// ----------[ Composables ]----------

const blockTarget = useMenuTarget(() => ({
    key: props.block.menu.key,
    subject: props.block.key,
    menu: props.block.menu,
}));
</script>

<template>
    <div class="group/code relative my-2" :data-context-menu="blockTarget.mark" data-code-block>
        <pre
            class="overflow-x-auto rounded-md bg-bg-2 px-3 py-2 font-mono text-[12px] leading-[1.6]"
        ><code v-text="block.code" /></pre>
        <span
            class="absolute top-1 right-1 hidden group-focus-within/code:inline-flex group-hover/code:inline-flex pointer-coarse:inline-flex"
        >
            <ItemMenuButton
                :mark="blockTarget.mark"
                :subject="block.menu.groups[0]?.items[0]?.label ?? block.key"
                :menu="block.menu"
            />
        </span>
    </div>
</template>
