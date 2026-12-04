<script setup lang="ts">
import { nextTick, onUpdated, ref, useId, useTemplateRef } from "vue";
import { placeNearAnchor } from "@/composables/fixedPlacement";
import { useDropdown } from "@/composables/useDropdown";
import { useMenuKeys } from "@/composables/useMenuKeys";
import Icon from "@components/icon/Icon.vue";
import { isFocusLeaving } from "@shared/focus";

/**
 * A button that opens a labelled menu: Enter, Space or Down open it on its first item and Up on its last, the arrows
 * move and wrap, typing jumps, Escape closes it with the focus back, and choosing an item closes it. Its items stay
 * mounted, so a form keeps its state. Its panel is fixed to the window beside the button, so a bar that clips or
 * scrolls never cuts it off.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        align?: "left" | "right";
        triggerClass?: string;
        disabled?: boolean;
        keepsOpenWithoutItems?: boolean;
    }>(),
    {
        align: "right",
        disabled: false,
        keepsOpenWithoutItems: false,
        triggerClass:
            "size-7 justify-center rounded-button text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text",
    },
);

const emit = defineEmits<{ opened: [] }>();

const { isOpen, toggle, close } = useDropdown("root");
const trigger = useTemplateRef<HTMLButtonElement>("trigger");
const panel = useTemplateRef<HTMLElement>("panel");
const panelId = useId();
const { items, focusAt, onKeydown } = useMenuKeys(panel);
const place = ref({ left: 0, top: 0 });

function placePanel(): void {
    const box = trigger.value?.getBoundingClientRect();
    const element = panel.value;

    if (box === undefined || element === null) {
        return;
    }

    place.value = placeNearAnchor(box, element.offsetWidth, element.offsetHeight, props.align);
}

async function openAt(position: "first" | "last"): Promise<void> {
    if (!isOpen.value) {
        toggle();
        emit("opened");
    }

    await nextTick();
    placePanel();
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
    trigger.value?.focus();
}

function closeAfterChoice(event: MouseEvent): void {
    const item = (event.target as Element).closest('[role^="menuitem"]');

    if (item === null || item.getAttribute("aria-disabled") === "true") {
        return;
    }

    closeToButton();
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

defineExpose({ open: () => openAt("first") });
</script>

<template>
    <div ref="root" class="relative" @focusout="closeWhenFocusLeaves">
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
                class="fixed z-(--z-menu) flex max-w-82.5 min-w-55 flex-col rounded-menu border border-border-2 bg-raised p-1.5 shadow-(--shadow-pop)"
                :style="{ left: `${place.left}px`, top: `${place.top}px` }"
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
