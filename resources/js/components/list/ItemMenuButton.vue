<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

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
        :label="translate('core.frontend.list.item_menu_button.more_actions')"
        haspopup="menu"
        :tooltip="false"
        data-item-menu
        @click.prevent.stop="openMenu"
    />
</template>
