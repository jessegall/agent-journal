<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { onUpdated, ref, useTemplateRef, watch } from "vue";
import { useMenuKeys } from "@/composables/useMenuKeys";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";

/**
 * A button that opens a labelled menu in a Popover, moved through and closed by a menu's keys. Its items stay mounted, so a
 * form keeps its state. An external menu draws no button: its owner opens it at a point, such as a right click.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        align?: "left" | "right";
        side?: "below" | "above";
        width?: number;
        triggerClass?: string;
        describedBy?: string;
        disabled?: boolean;
        keepsOpenWithoutItems?: boolean;
        keepsMounted?: boolean;
        external?: boolean;
        raised?: boolean;
    }>(),
    {
        external: false,
        raised: false,
        align: "right",
        side: "below",
        width: undefined,
        describedBy: undefined,
        disabled: false,
        keepsOpenWithoutItems: false,
        keepsMounted: true,
        triggerClass:
            "size-7 justify-center rounded-button text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text",
    },
);

const emit = defineEmits<{
    opened: [];
    closed: [];
}>();

const isOpen = defineModel<boolean>("open", { default: false });

// ----------[ State ]----------

const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");
const panel = useTemplateRef<HTMLElement>("panel");
const point = ref<{ x: number; y: number } | undefined>(undefined);
const invoker = ref<HTMLElement | null>(null);
let firstFocus: "first" | "last" = "first";

// ----------[ Composables ]----------

const { items, focusAt, onKeydown } = useMenuKeys(panel);

// ----------[ Watchers ]----------

watch(
    isOpen,
    (shown) => {
        if (shown) {
            focusAt(firstFocus);
            firstFocus = "first";
        }
    },
    { flush: "post" },
);

// ----------[ Lifecycle ]----------

onUpdated(() => {
    if (!isOpen.value) {
        return;
    }

    if (items().length === 0) {
        if (!props.keepsOpenWithoutItems) {
            closeToButton();
        }

        return;
    }

    if (!panel.value?.contains(document.activeElement)) {
        focusAt("first");
    }
});

// ----------[ Methods ]----------

function openAt(position: "first" | "last"): void {
    firstFocus = position;

    if (isOpen.value) {
        focusAt(position);

        return;
    }

    isOpen.value = true;
    emit("opened");
}

function toggleFromButton(): void {
    if (isOpen.value) {
        popover.value?.dismiss();

        return;
    }

    openAt("first");
}

function closeToButton(): void {
    popover.value?.close();
}

function openAtPoint(left: number, top: number, from: HTMLElement): void {
    point.value = { x: left, y: top };
    invoker.value = from;
    openAt("first");
}

function closeAfterChoice(event: MouseEvent): void {
    const item = (event.target as Element).closest('[role^="menuitem"]');

    if (item === null || item.getAttribute("aria-disabled") === "true") {
        return;
    }

    if (hasChoiceMovedFocus()) {
        popover.value?.dismiss();

        return;
    }

    closeToButton();
}

function hasChoiceMovedFocus(): boolean {
    const focused = document.activeElement;

    return focused !== null && focused !== document.body && panel.value?.contains(focused) !== true;
}

// ----------[ Exports ]----------

defineExpose({
    open: () => openAt("first"),
    openAtPoint,
    close: closeToButton,
});
</script>

<template>
    <div class="relative">
        <Popover
            ref="popover"
            v-model:open="isOpen"
            :label="label"
            :align="align"
            :side="side"
            :width="width"
            :point="point"
            :invoker="invoker"
            :keeps-mounted="keepsMounted"
            :raised="raised"
            keeps-focus
            closes-on-focus-leave
            @closed="emit('closed')"
        >
            <template v-if="!external" #trigger="{ open, panelId }">
                <BaseButton
                    aria-haspopup="menu"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    :aria-label="label"
                    :aria-describedby="describedBy"
                    :title="describedBy === undefined ? label : undefined"
                    :disabled="disabled"
                    class="inline-flex items-center transition-colors duration-(--duration-hover) motion-reduce:transition-none disabled:cursor-default disabled:opacity-45"
                    :class="triggerClass"
                    @click="toggleFromButton"
                    @keydown.down.prevent="openAt('first')"
                    @keydown.up.prevent="openAt('last')"
                >
                    <slot name="trigger">
                        <Icon name="dots-vertical" />
                    </slot>
                </BaseButton>
            </template>
            <slot name="header" />
            <div
                ref="panel"
                role="menu"
                :aria-label="label"
                class="flex max-h-[min(24rem,calc(100vh-2rem))] max-w-82.5 min-w-55 flex-col overflow-y-auto"
                @keydown="onKeydown"
                @click="closeAfterChoice"
            >
                <div class="flex flex-col p-1.5">
                    <slot />
                </div>
                <slot name="footer" />
            </div>
        </Popover>
    </div>
</template>
