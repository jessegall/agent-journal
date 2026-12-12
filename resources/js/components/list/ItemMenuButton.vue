<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The visible way into an item's context menu: a vertical ellipsis that opens, below itself, the menu a right click on
 * the item opens, by sending the same contextmenu event.
 */
function openMenu(event: MouseEvent): void {
    const button = event.currentTarget as HTMLElement;
    const bounds = button.getBoundingClientRect();
    const opening = new MouseEvent("contextmenu", {
        bubbles: true,
        cancelable: true,
        clientX: bounds.left,
        clientY: bounds.bottom,
    });

    button.dispatchEvent(opening);
}
</script>

<template>
    <Button
        variant="icon"
        size="sm"
        aria-label="More actions"
        aria-haspopup="menu"
        data-item-menu
        @click.prevent.stop="openMenu"
    >
        <Icon name="dots-vertical" :size="14" />
    </Button>
</template>
