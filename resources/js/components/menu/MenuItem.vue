<script setup lang="ts">
import MenuItemSide from "@components/menu/MenuItemSide.vue";
import type { UrlMethodPair } from "@inertiajs/core";
import { Link } from "@inertiajs/vue3";
import { computed, inject, ref } from "vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * One line of a menu: a link when it has an address, else a button. A choice ends in a circle or a box that is filled once it
 * is chosen, a pending one shows a spinner, a dangerous one has the danger colour, and in a ListBox it is an option with the active look.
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

const tag = computed(() => {
    if (!isLink.value) return "button";

    return props.download ? "a" : Link;
});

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
        :is="tag"
        :href="isLink ? href : undefined"
        :download="download || undefined"
        :only="isLink ? only : undefined"
        :type="isLink ? undefined : type"
        :disabled="isLink ? undefined : disabled || pending"
        :id="id"
        :role="role"
        :aria-selected="option ? (checked ?? isActive) : undefined"
        :aria-checked="checked === undefined || option ? undefined : checked"
        :aria-busy="pending || undefined"
        tabindex="-1"
        class="group/choice flex w-full items-center pointer-coarse:min-h-11 pointer-coarse:text-card gap-[9px] rounded-control px-2 py-1.5 text-left text-field outline-none hover:bg-sel focus-visible:bg-sel focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus disabled:cursor-default disabled:opacity-45 disabled:hover:bg-transparent aria-disabled:cursor-default aria-disabled:opacity-45"
        :class="[
            colors,
            { 'font-medium text-text': checked, 'bg-sel text-text ring-1 ring-inset ring-border-3': isActive },
        ]"
        @keydown="clickLinkOnSpace"
    >
        <template v-if="$slots.leading">
            <MenuItemSide>
                <slot name="leading" />
            </MenuItemSide>
        </template>
        <span class="block min-w-0 flex-1 truncate">
            <slot />
        </span>
        <template v-if="pending">
            <Spinner />
        </template>
        <template v-if="$slots.trailing">
            <MenuItemSide>
                <slot name="trailing" />
            </MenuItemSide>
        </template>
        <template v-if="checked !== undefined">
            <ChoiceMark :is-chosen="checked" :takes-several="!radio" />
        </template>
    </component>
</template>
