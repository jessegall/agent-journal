<script setup lang="ts">
import MenuItemSide from "@components/menu/MenuItemSide.vue";
import type { UrlMethodPair } from "@inertiajs/core";
import { Link } from "@inertiajs/vue3";
import { computed, inject, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import Spinner from "@components/feedback/Spinner.vue";
import SwitchMark from "@components/form/SwitchMark.vue";

/**
 * One row of a Menu: leading slot, label and subline, trailing slot; a link with an href, else a button. A ticked item
 * is a menuitemcheckbox or menuitemradio with a tick or switch, a pending one shows a spinner, a dangerous one has the
 * danger colour, and in a ListBox it is an option with the active look.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        id?: string;
        option?: boolean;
        href?: string | UrlMethodPair;
        download?: boolean;
        only?: string[];
        type?: "button" | "submit";
        checked?: boolean;
        switch?: boolean;
        radio?: boolean;
        pending?: boolean;
        disabled?: boolean;
        active?: boolean;
        danger?: boolean;
    }>(),
    {
        id: undefined,
        option: false,
        href: undefined,
        only: undefined,
        type: "button",
        checked: undefined,
        switch: false,
        radio: false,
        pending: false,
        disabled: false,
        active: false,
        danger: false,
    },
);

// ----------[ Composables ]----------

const listBoxActiveId = inject(listBoxActiveKey, ref(null));

// ----------[ Computed ]----------

const isLink = computed(() => props.href !== undefined && !props.disabled);

const colors = computed(() =>
    props.danger
        ? "text-danger hover:bg-danger-soft focus-visible:bg-danger-soft"
        : "text-text-2 hover:text-text focus-visible:text-text disabled:hover:text-text-2",
);

const isActive = computed(() => props.active || (props.id !== undefined && props.id === listBoxActiveId.value));

const role = computed(() => {
    if (props.option) {
        return "option";
    }

    if (props.checked === undefined) {
        return "menuitem";
    }

    return props.radio ? "menuitemradio" : "menuitemcheckbox";
});

// ----------[ Methods ]----------

function clickLinkOnSpace(event: KeyboardEvent): void {
    if (!isLink.value || event.key !== " ") {
        return;
    }

    event.preventDefault();
    (event.currentTarget as HTMLElement).click();
}
</script>

<template>
    <component
        :is="isLink ? (download ? 'a' : Link) : 'button'"
        :href="isLink ? href : undefined"
        :download="download || undefined"
        :only="isLink ? only : undefined"
        :type="isLink ? undefined : type"
        :disabled="isLink ? undefined : disabled || pending"
        :id="id"
        :role="role"
        :aria-selected="option ? isActive : undefined"
        :aria-checked="checked === undefined || option ? undefined : checked"
        :aria-busy="pending || undefined"
        tabindex="-1"
        class="flex w-full items-center gap-[9px] rounded-control px-2 py-1.5 text-left text-field outline-none hover:bg-sel focus-visible:bg-sel focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus disabled:cursor-default disabled:opacity-45 disabled:hover:bg-transparent aria-disabled:cursor-default aria-disabled:opacity-45"
        :class="[colors, { 'bg-sel text-text ring-2 ring-inset ring-focus': isActive }]"
        @keydown="clickLinkOnSpace"
    >
        <template v-if="$slots.leading">
            <MenuItemSide>
                <slot name="leading" />
            </MenuItemSide>
        </template>
        <span class="flex min-w-0 flex-1 flex-col">
            <slot />
        </span>
        <template v-if="props.switch && checked !== undefined">
            <SwitchMark :checked="checked" />
        </template>
        <template v-else-if="checked">
            <MenuItemSide>
                <Icon name="tick" :size="14" />
            </MenuItemSide>
        </template>
        <template v-if="pending">
            <Spinner />
        </template>
        <template v-if="$slots.trailing">
            <MenuItemSide>
                <slot name="trailing" />
            </MenuItemSide>
        </template>
    </component>
</template>
