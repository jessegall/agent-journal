<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { MenuData, ShellData } from "@/generated/types/core";
import { useMenuHost } from "@shared/useContextMenu";

/**
 * The visible way into a record's menu: a vertical ellipsis named after the record that opens, below itself, the menu
 * of its mark; a menu the page holds already opens at once.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        mark: string;
        subject: string;
        menu?: MenuData | null;
        icon?: IconName;
        round?: boolean;
    }>(),
    {
        menu: null,
        icon: "dots-vertical",
        round: false,
    },
);

// ----------[ Composables ]----------

const host = useMenuHost();
const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const label = computed(() => page.props.shell?.menu.moreActionsFor.replace(":subject", props.subject) ?? props.subject);
const isOpen = computed(() => host.opened.value?.target.mark === props.mark);

// ----------[ Methods ]----------

function openMenu(event: MouseEvent): void {
    const button = event.currentTarget as HTMLElement;
    const bounds = button.getBoundingClientRect();

    host.open(
        { mark: props.mark, element: button, opener: button },
        { left: bounds.left, top: bounds.bottom },
        props.menu,
    );
}
</script>

<template>
    <IconButton
        :icon="icon"
        :size="round ? 'lg' : 'md'"
        :round="round"
        :label="label"
        haspopup="menu"
        :expanded="isOpen"
        :tooltip="false"
        :data-context-menu="mark"
        data-item-menu
        @click.prevent.stop="openMenu"
    />
</template>
