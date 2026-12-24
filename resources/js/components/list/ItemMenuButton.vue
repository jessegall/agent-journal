<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { MenuData } from "@/generated/types/core";
import { useMenuHost } from "@shared/useContextMenu";

/**
 * The visible way into a record's menu: an ellipsis named after the record that opens, below itself, the menu
 * of its mark; a menu the page holds already opens at once. On a phone the title, else that name, stands above the
 * menu. Between square controls it is square like them.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        mark: string;
        subject: string;
        title?: string;
        menu?: MenuData | null;
        square?: boolean;
    }>(),
    {
        title: undefined,
        menu: null,
        square: false,
    },
);

// ----------[ Composables ]----------

const host = useMenuHost();
const page = usePage();

// ----------[ Computed ]----------

const label = computed(() => page.props.shell.menu.moreActionsFor.replace(":subject", props.subject));
const isOpen = computed(() => host.opened.value?.target.mark === props.mark);

// ----------[ Methods ]----------

function openMenu(event: MouseEvent): void {
    const button = event.currentTarget as HTMLElement;
    const bounds = button.getBoundingClientRect();

    host.open(
        { mark: props.mark, element: button, opener: button, title: props.title ?? props.subject },
        { left: bounds.left, top: bounds.bottom },
        props.menu,
    );
}
</script>

<template>
    <IconButton
        icon="dots"
        :size="square ? 'md' : 'lg'"
        :round="!square"
        bold
        :icon-size="14"
        :label="label"
        haspopup="menu"
        :expanded="isOpen"
        :tooltip="false"
        :data-context-menu="mark"
        data-item-menu
        @click.prevent.stop="openMenu"
    />
</template>
