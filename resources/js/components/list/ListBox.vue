<script setup lang="ts">
import { nextTick, onMounted, onUpdated, provide, useTemplateRef, watch } from "vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import { useShortcuts } from "@shared/shortcuts";

/**
 * A list with one active option, driven from a field that keeps the focus: the field passes its keydown to controlKeys
 * (Down, Up, Home and End move and wrap, Enter chooses) or calls moveActive and chooseActive, and names the list and
 * the active option (the activeId model) in its aria attributes.
 */
withDefaults(defineProps<{ label: string; size?: "popover" | "palette" | "bare" }>(), { size: "popover" });

const activeId = defineModel<string | null>("activeId", { default: null });
const list = useTemplateRef<HTMLElement>("list");

provide(listBoxActiveKey, activeId);

useShortcuts("Menus and lists", [
    { keys: ["↑", "↓"], does: "Move between items" },
    { keys: ["Enter"], does: "Choose the active item" },
]);

function options(): HTMLElement[] {
    if (list.value === null) {
        return [];
    }

    return Array.from(
        list.value.querySelectorAll<HTMLElement>('[role="option"]:not(:disabled):not([aria-disabled="true"])'),
    );
}

function controlKeys(event: KeyboardEvent): void {
    const shown = options();

    if (shown.length === 0) {
        return;
    }

    const current = shown.findIndex((option) => option.id === activeId.value);

    if (event.key === "Enter") {
        event.preventDefault();
        shown[current]?.click();

        return;
    }

    const targets: Record<string, number> = {
        ArrowDown: current + 1,
        ArrowUp: current < 0 ? shown.length - 1 : current - 1,
        Home: 0,
        End: shown.length - 1,
    };

    if (!(event.key in targets)) {
        return;
    }

    event.preventDefault();
    activeId.value = shown[(targets[event.key] + shown.length) % shown.length].id;
}

function keepAnActiveOption(): void {
    const shown = options();

    if (shown.some((option) => option.id === activeId.value)) {
        return;
    }

    activeId.value = shown[0]?.id ?? null;
}

onMounted(keepAnActiveOption);
onUpdated(keepAnActiveOption);

watch(activeId, async (id) => {
    await nextTick();

    options()
        .find((option) => option.id === id)
        ?.scrollIntoView({ block: "nearest" });
});

/**
 * Moves the active option one step down or up, wrapping at the ends.
 */
function moveActive(step: 1 | -1): void {
    controlKeys(new KeyboardEvent("keydown", { key: step === 1 ? "ArrowDown" : "ArrowUp" }));
}

/**
 * Chooses the active option, as Enter does.
 */
function chooseActive(): void {
    controlKeys(new KeyboardEvent("keydown", { key: "Enter" }));
}

defineExpose({ controlKeys, moveActive, chooseActive });
</script>

<template>
    <div
        ref="list"
        role="listbox"
        :aria-label="label"
        :class="
            {
                popover: 'overflow-y-auto p-1.5 max-h-85',
                palette: 'overflow-y-auto p-1.5 max-h-105',
                bare: '',
            }[size]
        "
    >
        <slot />
    </div>
</template>
