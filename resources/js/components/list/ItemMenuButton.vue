<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";

/**
 * The visible way into an item's context menu: a vertical ellipsis that opens, below itself, the menu a right click on
 * the item opens, by sending the same contextmenu event.
 */

// ----------[ Methods ]----------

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
    <IconButton
        icon="dots-vertical"
        label="More actions"
        haspopup="menu"
        :tooltip="false"
        data-item-menu
        @click.prevent.stop="openMenu"
    />
</template>
