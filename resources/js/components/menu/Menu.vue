<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { onBeforeUnmount, onUpdated, ref, useTemplateRef } from "vue";
import { useMenuKeys } from "@/composables/useMenuKeys";
import Icon from "@components/icon/Icon.vue";
import MenuBody from "@components/menu/MenuBody.vue";
import Popover from "@components/menu/Popover.vue";

/**
 * A button that opens a labelled menu in a Popover, moved through and closed by a menu's keys. Its items stay mounted, so a
 * form keeps its state. An external menu draws no button: its owner opens it at a point, such as a right click.
 */

// ----------[ Types ]----------

type MenuEnd = "first" | "last";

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
        sheetOnPhone?: boolean;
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
            "size-7 justify-center rounded-full text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text",
    },
);

const emit = defineEmits<{
    opened: [];
    closed: [];
}>();

const isOpen = defineModel<boolean>("open", { default: false });

const START: MenuEnd = "first";

// ----------[ State ]----------

const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");
const panel = useTemplateRef<HTMLElement>("panel");
const point = ref<{ x: number; y: number } | undefined>(undefined);
const invoker = ref<HTMLElement | null>(null);
let firstFocus: MenuEnd = START;
const lateItems = new MutationObserver(focusLateItems);

// ----------[ Composables ]----------

const { items, focusAt, onKeydown } = useMenuKeys(panel);

// ----------[ Lifecycle ]----------

onUpdated(() => {
    if (!isOpen.value) {
        return;
    }

    if (items().length === 0 && !props.keepsOpenWithoutItems) {
        closeToButton();

        return;
    }

    if (!panel.value?.contains(document.activeElement)) {
        focusAt(START);
    }
});

onBeforeUnmount(() => lateItems.disconnect());

// ----------[ Methods ]----------

function openAt(position: MenuEnd): void {
    firstFocus = position;

    if (isOpen.value) {
        focusAt(position);

        return;
    }

    isOpen.value = true;
    emit("opened");
}

function focusShown(): void {
    const position = firstFocus;

    firstFocus = START;
    focusAt(position);

    // The items of a menu the server sends come in once it stands open.
    if (items().length > 0 || panel.value === null) return;

    lateItems.disconnect();
    lateItems.observe(panel.value, { subtree: true, childList: true });
}

function focusLateItems(): void {
    if (items().length === 0) return;

    lateItems.disconnect();
    if (isOpen.value) focusAt(START);
}

function openWithArrow(event: KeyboardEvent, position: MenuEnd): void {
    if ((event.currentTarget as Element).closest('[role="menu"]') !== null) return;

    event.preventDefault();
    openAt(position);
}

function toggleFromButton(): void {
    if (isOpen.value) {
        popover.value?.dismiss();

        return;
    }

    openAt(START);
}

function closeToButton(): void {
    popover.value?.close();
}

function openAtPoint(left: number, top: number, from: HTMLElement): void {
    point.value = { x: left, y: top };
    invoker.value = from;
    openAt(START);
}

function closeAfterChoice(event: MouseEvent): void {
    const item = (event.target as Element).closest('[role^="menuitem"]');

    const line = item?.closest("[data-setting-line]") ?? null;

    if (
        item === null ||
        // A value chosen on a line in this menu keeps it open; the small menu of that line itself closes.
        panel.value?.contains(line) === true ||
        item.getAttribute("aria-disabled") === "true"
    ) {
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
    open: () => openAt(START),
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
            :sheet-on-phone="sheetOnPhone"
            keeps-focus
            closes-on-focus-leave
            @placed="focusShown"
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
                    @keydown.down="openWithArrow($event, 'first')"
                    @keydown.up="openWithArrow($event, 'last')"
                >
                    <slot name="trigger">
                        <Icon name="dots" :size="14" bold />
                    </slot>
                </BaseButton>
            </template>
            <slot name="header" />
            <div
                ref="panel"
                role="menu"
                :aria-label="label"
                class="flex max-h-[min(24rem,calc(100vh-2rem))] min-w-58 flex-col overflow-y-auto"
                :class="{ 'max-w-82.5': !sheetOnPhone }"
                @keydown="onKeydown"
                @click="closeAfterChoice"
            >
                <MenuBody><slot /></MenuBody>
                <slot name="footer" />
            </div>
        </Popover>
    </div>
</template>
