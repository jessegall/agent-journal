<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import { hasPanelInTopLayer, overlayTarget, showInTopLayer } from "@shared/overlayLayer";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        open: boolean;
        position?: "top" | "bottom" | "pane";
        initialFocus?: string;
        returnFocus?: HTMLElement;
        isSheetOnPhone?: boolean;
        suspended?: boolean;
        raised?: boolean;
        appears?: boolean;
        leavesFocus?: boolean;
    }>(),
    {
        position: "top",
        initialFocus: undefined,
        returnFocus: undefined,
        isSheetOnPhone: false,
        suspended: false,
        raised: false,
        appears: true,
        leavesFocus: false,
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

const MOTION = { enter: 180, leave: 120 };
const FIELD = "input:not([disabled]), select:not([disabled]), textarea:not([disabled])";

// ----------[ State ]----------

const content = useTemplateRef<HTMLElement>("overlay");
const isAbovePanel = ref(false);
let opener: HTMLElement | null = null;

// ----------[ Watchers ]----------

watch(
    () => props.open,
    (isOpen) => (isOpen ? void show() : giveFocusBack()),
);

// ----------[ Lifecycle ]----------

useShortcuts(
    translate("core.frontend.dialog.root.anywhere"),
    [{ keys: ["Esc"], does: translate("core.frontend.dialog.root.close") }],
    () => props.open,
);

onMounted(() => {
    document.addEventListener("keydown", keepLostFocus);

    if (props.open) {
        void show();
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

async function show(): Promise<void> {
    opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    isAbovePanel.value = props.position !== "pane" && hasPanelInTopLayer();
    await nextTick();

    if (isAbovePanel.value && content.value !== null) showInTopLayer(content.value);

    if (!props.leavesFocus) takeFocus();
}

function takeFocus(): void {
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
            :appear="appears"
            :duration="MOTION"
            enter-active-class="transition-opacity duration-(--duration-hover) motion-reduce:transition-none [&>[aria-modal]]:transition-transform [&>[aria-modal]]:duration-(--duration-pop) [&>[aria-modal]]:ease-journal motion-reduce:[&>[aria-modal]]:transition-none"
            enter-from-class="opacity-0 [&>[aria-modal]]:translate-y-1 motion-reduce:[&>[aria-modal]]:translate-y-0"
            leave-active-class="transition-opacity duration-(--duration-hover) ease-linear motion-reduce:transition-none"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="inset-0 flex justify-center"
                :popover="isAbovePanel ? 'manual' : undefined"
                :class="[
                    {
                        top: 'fixed z-(--z-dialog) items-start [&>[aria-modal]]:mt-24',
                        bottom: 'fixed z-(--z-dialog) items-end',
                        pane: 'absolute z-5 items-center',
                    }[position],
                    {
                        'max-[759px]:items-end max-[759px]:[&>[aria-modal]]:mx-2 max-[759px]:[&>[aria-modal]]:mt-0 max-[759px]:[&>[aria-modal]]:mb-[max(8px,env(safe-area-inset-bottom))]':
                            isSheetOnPhone,
                        'm-0 h-full max-h-none w-full max-w-none overflow-visible border-0 bg-transparent p-0':
                            isAbovePanel,
                    },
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
