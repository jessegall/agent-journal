<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, useTemplateRef, watch } from "vue";
import { overlayTarget } from "@shared/overlayLayer";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        open: boolean;
        position?: "top-64" | "top-72" | "top-180" | "bottom" | "pane";
        initialFocus?: string;
        returnFocus?: HTMLElement;
        mobileSheet?: boolean;
        suspended?: boolean;
        raised?: boolean;
    }>(),
    {
        position: "top-64",
        initialFocus: undefined,
        returnFocus: undefined,
        mobileSheet: false,
        suspended: false,
        raised: false,
    },
);

defineSlots<{
    default: () => unknown;
}>();

const emit = defineEmits<{
    close: [];
}>();

const FOCUSABLE =
    'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const FIELD = "input:not([disabled]), select:not([disabled]), textarea:not([disabled])";

// ----------[ State ]----------

const content = useTemplateRef<HTMLElement>("overlay");
let opener: HTMLElement | null = null;

// ----------[ Watchers ]----------

watch(
    () => props.open,
    (isOpen) => (isOpen ? void takeFocus() : giveFocusBack()),
);

// ----------[ Lifecycle ]----------

useShortcuts(
    "Anywhere",
    [{ keys: ["Esc"], does: translate("core.frontend.dialog.root.close_a_dialog_menu") }],
    () => props.open,
);

onMounted(() => {
    document.addEventListener("keydown", keepLostFocus);

    if (props.open) {
        void takeFocus();
    }
});

onBeforeUnmount(() => {
    document.removeEventListener("keydown", keepLostFocus);

    if (props.open) {
        giveFocusBack();
    }
});

// ----------[ Methods ]----------

function dialogElement(): HTMLElement | null {
    return content.value?.querySelector<HTMLElement>('[role="dialog"], [role="alertdialog"]') ?? null;
}

function giveFocusBack(): void {
    (props.returnFocus ?? opener)?.focus();
    opener = null;
}

async function takeFocus(): Promise<void> {
    opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    await nextTick();

    const dialog = dialogElement();
    const wanted = props.initialFocus === undefined ? null : dialog?.querySelector<HTMLElement>(props.initialFocus);

    (wanted ?? dialog?.querySelector<HTMLElement>(FIELD) ?? dialog)?.focus();
}

function keepLostFocus(event: KeyboardEvent): void {
    if (props.open && document.activeElement === document.body) keepFocusInside(event);
}

function keepFocusInside(event: KeyboardEvent): void {
    if (props.suspended) return;
    if (event.key === "Escape") {
        event.stopPropagation();
        emit("close");

        return;
    }

    const dialog = dialogElement();

    if (event.key !== "Tab" || dialog === null) {
        return;
    }

    const focusable = [...dialog.querySelectorAll<HTMLElement>(FOCUSABLE)];

    if (focusable.length === 0) {
        event.preventDefault();

        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const isLeaving = event.shiftKey
        ? document.activeElement === first || document.activeElement === dialog
        : document.activeElement === last;

    if (!isLeaving) {
        return;
    }

    event.preventDefault();
    (event.shiftKey ? last : first).focus();
}
</script>

<template>
    <Teleport :to="overlayTarget()" :disabled="position === 'pane'">
        <Transition
            appear
            enter-active-class="transition-opacity duration-(--duration-pop) ease-journal [&>[aria-modal]]:transition-transform [&>[aria-modal]]:duration-(--duration-pop) [&>[aria-modal]]:ease-journal"
            enter-from-class="opacity-0 [&>[aria-modal]]:translate-y-2 motion-reduce:[&>[aria-modal]]:translate-y-0"
            leave-active-class="transition-opacity duration-(--duration-pop) ease-journal [&>[aria-modal]]:transition-transform [&>[aria-modal]]:duration-(--duration-pop) [&>[aria-modal]]:ease-journal"
            leave-to-class="opacity-0 [&>[aria-modal]]:translate-y-2 motion-reduce:[&>[aria-modal]]:translate-y-0"
        >
            <div
                v-if="open"
                class="inset-0 flex justify-center"
                :class="[
                    {
                        'top-64': 'fixed z-(--z-dialog) items-start [&>[aria-modal]]:mt-16',
                        'top-72': 'fixed z-(--z-dialog) items-start [&>[aria-modal]]:mt-18',
                        'top-180': 'fixed z-(--z-dialog) items-start [&>[aria-modal]]:mt-[min(180px,30vh)]',
                        bottom: 'fixed z-(--z-dialog) items-end',
                        pane: 'absolute z-5 items-center',
                    }[position],
                    { 'max-[759px]:items-end max-[759px]:[&>[aria-modal]]:mt-0': mobileSheet },
                ]"
                :style="raised ? { zIndex: 'var(--z-dialog-menu)' } : undefined"
                :inert="suspended"
                :aria-hidden="suspended || undefined"
                ref="overlay"
                data-dialog-overlay
                @keydown="keepFocusInside"
            >
                <slot />
            </div>
        </Transition>
    </Teleport>
</template>
