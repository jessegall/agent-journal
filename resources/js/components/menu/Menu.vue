<script setup lang="ts">
import { nextTick, onUpdated, ref, useId, useTemplateRef, watch } from "vue";
import { positionNearAnchor } from "@/composables/fixedPosition";
import { useDropdown } from "@/composables/useDropdown";
import { useMenuKeys } from "@/composables/useMenuKeys";
import Icon from "@components/icon/Icon.vue";
import { isFocusLeaving } from "@shared/focus";

/**
 * A button that opens a labelled menu: the keys open, move, jump and close it as a menu's do, choosing closes it, its
 * items stay mounted so a form keeps its state, and its panel is fixed to the window so no bar clips it. An external
 * menu draws no button: its owner opens it at a point, such as a right click, and focus goes back to what opened it.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        align?: "left" | "right";
        triggerClass?: string;
        disabled?: boolean;
        keepsOpenWithoutItems?: boolean;
        external?: boolean;
    }>(),
    {
        external: false,
        align: "right",
        disabled: false,
        keepsOpenWithoutItems: false,
        triggerClass:
            "size-7 justify-center rounded-button text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text",
    },
);

const emit = defineEmits<{ opened: []; closed: [] }>();

const { isOpen, toggle, close } = useDropdown("root");
watch(isOpen, (open) => { if (!open) emit("closed"); });
const trigger = useTemplateRef<HTMLButtonElement>("trigger");
const panel = useTemplateRef<HTMLElement>("panel");
const panelId = useId();
const { items, focusAt, onKeydown } = useMenuKeys(panel);
const coordinates = ref({ left: 0, top: 0 });
const point = ref<DOMRect | null>(null);
let invoker: HTMLElement | null = null;

function locationPanel(): void {
    const box = point.value ?? trigger.value?.getBoundingClientRect();
    const element = panel.value;

    if (box === undefined || element === null) {
        return;
    }

    coordinates.value = positionNearAnchor(box, element.offsetWidth, element.offsetHeight, props.align);
}

async function openAt(position: "first" | "last"): Promise<void> {
    if (!isOpen.value) {
        toggle();
        emit("opened");
    }

    await nextTick();
    locationPanel();
    focusAt(position);
}

function toggleFromButton(): void {
    if (isOpen.value) {
        close();

        return;
    }

    void openAt("first");
}

function closeToButton(): void {
    close();
    (invoker ?? trigger.value)?.focus();
}

/**
 * Opens the menu at a point of the window, such as where a right click fell, its focus to go back to the invoker.
 */
async function openAtPoint(left: number, top: number, from: HTMLElement): Promise<void> {
    point.value = new DOMRect(left, top, 0, 0);
    invoker = from;
    await openAt("first");
}

function closeAfterChoice(event: MouseEvent): void {
    const item = (event.target as Element).closest('[role^="menuitem"]');

    if (item === null || item.getAttribute("aria-disabled") === "true") {
        return;
    }

    if (hasChoiceMovedFocus()) {
        close();

        return;
    }

    closeToButton();
}

/**
 * Whether the chosen item sent focus somewhere of its own, such as Reply to the composer, which keeps it there.
 */
function hasChoiceMovedFocus(): boolean {
    const focused = document.activeElement;

    return focused !== null && focused !== document.body && panel.value?.contains(focused) !== true;
}

function closeWhenFocusLeaves(event: FocusEvent): void {
    if (isFocusLeaving(event)) {
        close();
    }
}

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

defineExpose({ open: () => openAt("first"), openAtPoint, close: closeToButton });
</script>

<template>
    <div ref="root" class="relative" @focusout="closeWhenFocusLeaves">
        <template v-if="!external">
            <button
                ref="trigger"
                type="button"
                aria-haspopup="menu"
                :aria-expanded="isOpen"
                :aria-controls="panelId"
                :aria-label="label"
                :title="label"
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
            </button>
        </template>
        <Transition
            enter-active-class="transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            enter-from-class="translate-y-1 opacity-0 motion-reduce:translate-y-0 motion-reduce:opacity-100"
        >
            <div
                v-show="isOpen"
                :id="panelId"
                ref="panel"
                role="menu"
                :aria-label="label"
                class="fixed z-(--z-menu) flex max-h-[min(24rem,calc(100vh-2rem))] max-w-82.5 min-w-55 flex-col overflow-y-auto rounded-menu border border-border-2 bg-raised p-1.5 shadow-(--shadow-pop)"
                :style="{ left: `${coordinates.left}px`, top: `${coordinates.top}px` }"
                @keydown="onKeydown"
                @keydown.tab="close"
                @keydown.escape.stop="closeToButton"
                @click="closeAfterChoice"
            >
                <slot />
            </div>
        </Transition>
    </div>
</template>
