<script lang="ts">
/**
 * The popovers that are open, the newest last: Escape closes only the newest.
 */
const openPopovers: symbol[] = [];
</script>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, useId, useTemplateRef, watch } from "vue";
import { positionNearAnchor, WINDOW_EDGE, ANCHOR_GAP } from "@/composables/fixedPosition";

/**
 * The one panel that opens from a button or a point, kept inside the window. It closes on Escape, which gives the focus
 * back, and on a press outside. It takes the focus as a dialog does, unless it keeps the focus where it was.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        point?: { x: number; y: number };
        invoker?: HTMLElement | null;
        align?: "left" | "right";
        width?: number;
        side?: "below" | "above";
        keepsFocus?: boolean;
        keepsMounted?: boolean;
        fitsTrigger?: boolean;
        closesOnScroll?: boolean;
        closesOnTab?: boolean;
        closesOnFocusLeave?: boolean;
    }>(),
    {
        point: undefined,
        invoker: null,
        align: "left",
        width: undefined,
        side: "below",
        keepsFocus: false,
        keepsMounted: false,
        fitsTrigger: false,
        closesOnScroll: false,
        closesOnTab: false,
        closesOnFocusLeave: false,
    },
);
const open = defineModel<boolean>("open", { default: false });
const emit = defineEmits<{ placed: []; closed: [] }>();

const panelId = useId();
const token = Symbol("popover");
const panel = useTemplateRef<HTMLElement>("panel");
const trigger = useTemplateRef<HTMLElement>("trigger");
const panelStyle = ref<Record<string, string>>({});
const minWidth = ref(0);

/**
 * The element the slot draws first: the box the panel opens beside and takes the focus back to.
 */
function triggerElement(): HTMLElement | null {
    return props.invoker ?? (trigger.value?.firstElementChild as HTMLElement | null | undefined) ?? null;
}

function triggerBox(): DOMRect {
    if (props.point !== undefined) {
        return new DOMRect(props.point.x, props.point.y, 0, 0);
    }

    return triggerElement()?.getBoundingClientRect() ?? new DOMRect(0, 0, 0, 0);
}

function toggle(): void {
    open.value = !open.value;
}

/**
 * Closes the panel and gives the focus back to its trigger.
 */
function close(): void {
    dismiss();
    triggerElement()?.focus();
}

/**
 * Closes the panel and leaves the focus where it is.
 */
function dismiss(): void {
    open.value = false;
}

async function showPanel(): Promise<void> {
    minWidth.value = props.fitsTrigger ? triggerBox().width : 0;
    await nextTick();
    const element = panel.value;

    if (!element) {
        return;
    }

    positionPanel(element);
    growth.observe(element);

    if (!props.keepsFocus && !element.contains(document.activeElement)) {
        element.focus();
    }

    emit("placed");
}

// What the panel holds can come after it opened, such as the actions of a context menu: it is placed again as it grows.
const growth = new ResizeObserver(() => {
    if (panel.value && open.value) positionPanel(panel.value);
});

function positionPanel(element: HTMLElement): void {
    const box = triggerBox();
    const width = element.offsetWidth;

    if (props.side === "above" && props.point === undefined) {
        const left = props.align === "right" ? box.right - width : box.left;

        panelStyle.value = {
            left: `${Math.max(WINDOW_EDGE, Math.min(left, window.innerWidth - width - WINDOW_EDGE))}px`,
            bottom: `${window.innerHeight - box.top + ANCHOR_GAP}px`,
            maxHeight: `${Math.max(0, box.top - ANCHOR_GAP - WINDOW_EDGE)}px`,
        };
    } else {
        const near = positionNearAnchor(box, width, element.offsetHeight, props.align);

        panelStyle.value = {
            left: `${near.left}px`,
            top: `${near.top}px`,
            maxHeight: `${window.innerHeight - 2 * WINDOW_EDGE}px`,
        };
    }
}

function isInside(target: Node | null): boolean {
    return target !== null && (panel.value?.contains(target) === true || trigger.value?.contains(target) === true);
}

function pressOutside(event: PointerEvent): void {
    if (!isInside(event.target as Node)) {
        dismiss();
    }
}

function pressKey(event: KeyboardEvent): void {
    if (event.key === "Tab" && (props.closesOnTab || props.closesOnFocusLeave)) {
        dismiss();

        return;
    }

    if (event.key === "Escape" && openPopovers[openPopovers.length - 1] === token) {
        event.stopPropagation();
        close();
    }
}

function scrollOutside(event: Event): void {
    if (!panel.value?.contains(event.target as Node)) {
        dismiss();
    }
}

function leaveFocus(event: FocusEvent): void {
    if (props.closesOnFocusLeave && !isInside(event.relatedTarget as Node | null)) {
        dismiss();
    }
}

function listen(): void {
    openPopovers.push(token);
    window.addEventListener("pointerdown", pressOutside, true);
    window.addEventListener("keydown", pressKey, true);

    if (props.closesOnScroll) {
        window.addEventListener("scroll", scrollOutside, true);
    }
}

function forget(): void {
    const index = openPopovers.indexOf(token);

    if (index !== -1) {
        openPopovers.splice(index, 1);
    }

    growth.disconnect();
    window.removeEventListener("pointerdown", pressOutside, true);
    window.removeEventListener("keydown", pressKey, true);
    window.removeEventListener("scroll", scrollOutside, true);
}

watch(
    open,
    (isOpen) => {
        if (isOpen) {
            listen();
            void showPanel();

            return;
        }

        forget();
        emit("closed");
    },
    { flush: "post" },
);
watch(
    () => props.point,
    () => {
        if (open.value) {
            void showPanel();
        }
    },
);
onMounted(() => {
    if (open.value) {
        listen();
        void showPanel();
    }
});
onBeforeUnmount(forget);

defineExpose({ open, toggle, close, dismiss });
</script>

<template>
    <template v-if="$slots.trigger">
        <span ref="trigger" class="contents" @focusout="leaveFocus">
            <slot name="trigger" :open="open" :toggle="toggle" :panel-id="panelId" />
        </span>
    </template>
    <Transition
        enter-active-class="transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
        enter-from-class="translate-y-1 opacity-0 motion-reduce:translate-y-0 motion-reduce:opacity-100"
    >
        <div
            v-if="open || keepsMounted"
            v-show="open"
            :id="panelId"
            ref="panel"
            :role="keepsFocus ? undefined : 'dialog'"
            tabindex="-1"
            :aria-label="keepsFocus ? undefined : label"
            class="fixed z-(--z-menu) w-max max-w-[calc(100vw-12px)] overflow-y-auto rounded-menu border border-border-2 bg-raised shadow-pop outline-none"
            :style="{
                ...panelStyle,
                width: width ? `${width}px` : undefined,
                minWidth: minWidth ? `${minWidth}px` : undefined,
            }"
            data-popover-panel
            :data-popover-above="side === 'above' ? '' : undefined"
            @focusout="leaveFocus"
        >
            <slot />
        </div>
    </Transition>
</template>
