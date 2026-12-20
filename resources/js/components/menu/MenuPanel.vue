<script setup lang="ts">
import { useTemplateRef } from "vue";
import { useMenuKeys } from "@/composables/useMenuKeys";
import MenuBody from "@components/menu/MenuBody.vue";

/**
 * The items of a menu that also holds a search or a track: the arrows move between the items, also from the search.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

// ----------[ State ]----------

const panel = useTemplateRef<HTMLElement>("panel");

// ----------[ Composables ]----------

const { onKeydown } = useMenuKeys(panel);

// ----------[ Methods ]----------

function press(event: KeyboardEvent): void {
    const isTyping = event.target instanceof HTMLInputElement;
    const isMove = event.key === "ArrowDown" || event.key === "ArrowUp";

    if (!isTyping || isMove) onKeydown(event);
}
</script>

<template>
    <div ref="panel" role="menu" :aria-label="label" data-menu-panel @keydown="press">
        <MenuBody><slot /></MenuBody>
    </div>
</template>
