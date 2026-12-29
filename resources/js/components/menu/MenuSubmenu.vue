<script setup lang="ts">
import { onBeforeUnmount, ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { Icon as IconName } from "@/generated/types/core";
import { PHONE_WIDTH } from "@shared/useMediaMatch";

/**
 * A menu item that opens more items in a panel beside it, with a click, Enter, the right arrow or a pointer that rests on it; the left arrow and
 * Escape go back to the item. On a phone the panel covers the menu, so a pointer that rests there opens nothing.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        label: string;
        note?: string | null;
        icon?: IconName | null;
        isAligned?: boolean;
        danger?: boolean;
        width?: number;
    }>(),
    {
        width: undefined,
        note: null,
        icon: null,
        isAligned: false,
        danger: false,
    },
);

const PANEL_GAP = 4;
const REST_MILLISECONDS = 180;

// ----------[ State ]----------

const isOpen = ref(false);
const isSheet = ref(false);
const choices = useTemplateRef<InstanceType<typeof Menu>>("choices");
let resting: number | undefined;

// ----------[ Lifecycle ]----------

onBeforeUnmount(forgetRest);

// ----------[ Methods ]----------

function rest(event: PointerEvent): void {
    const parent = event.currentTarget as HTMLElement;

    if (event.pointerType !== "mouse" || isOpen.value || isOnPhone()) return;

    resting = window.setTimeout(() => openBeside(parent), REST_MILLISECONDS);
}

function forgetRest(): void {
    window.clearTimeout(resting);
}

function openChoices(event: Event): void {
    openBeside(event.currentTarget as HTMLElement);
}

function openBeside(parent: HTMLElement): void {
    forgetRest();

    const box = parent.getBoundingClientRect();

    isOpen.value = true;
    isSheet.value = isOnPhone();
    choices.value?.openAtPoint(box.right + PANEL_GAP, box.top, parent);
}

function isOnPhone(): boolean {
    return window.matchMedia(PHONE_WIDTH).matches;
}

function closeChoices(): void {
    choices.value?.close();
}
</script>

<template>
    <MenuItem
        class="aria-expanded:bg-sel"
        aria-haspopup="menu"
        :aria-expanded="isOpen"
        :danger="danger"
        data-menu-submenu
        @click.stop="openChoices"
        @pointerenter="rest"
        @pointerleave="forgetRest"
        @keydown.right.prevent="openChoices"
    >
        <template v-if="$slots.leading || isAligned || icon" #leading>
            <slot name="leading"><MenuItemIcon :icon="icon" /></slot>
        </template>
        {{ label }}
        <template #trailing>
            <template v-if="note">
                <span class="text-small text-text-3">{{ note }}</span>
            </template>
            <Icon name="chevron" :size="12" />
        </template>
    </MenuItem>
    <Menu
        ref="choices"
        external
        keeps-open-without-items
        :keeps-mounted="false"
        align="left"
        :label="label"
        :width="width"
        sheet-on-phone
        data-menu-choices
        @closed="isOpen = false"
    >
        <div class="contents" @keydown.left.stop.prevent="closeChoices">
            <template v-if="isSheet">
                <MenuItem data-menu-back @click.stop="closeChoices">
                    <template #leading><MenuItemIcon icon="back" /></template>
                    {{ label }}
                </MenuItem>
                <MenuSeparator />
            </template>
            <slot />
        </div>
    </Menu>
</template>
