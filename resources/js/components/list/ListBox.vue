<script setup lang="ts">
import { computed, nextTick, onMounted, onUpdated, provide, useTemplateRef, watch } from "vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

/**
 * A list with one active option, driven from a field that keeps the focus: the field passes its keydown to controlKeys
 * (Down, Up, Home and End move and wrap, Enter chooses) or calls moveActive and chooseActive, and names the list and
 * the active option (the activeId model) in its aria attributes. Without marksActive no option looks active, such as on a
 * touch screen where no key is pressed yet.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        size?: "popover" | "palette" | "bare";
        marksActive?: boolean;
    }>(),
    {
        size: "popover",
        marksActive: true,
    },
);

const activeId = defineModel<string | null>("activeId", { default: null });

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");

// ----------[ Computed ]----------

const markedId = computed(() => (props.marksActive ? activeId.value : null));

// ----------[ Watchers ]----------

watch(activeId, async (id) => {
    await nextTick();

    options()
        .find((option) => option.id === id)
        ?.scrollIntoView({ block: "nearest" });
});

// ----------[ Lifecycle ]----------

provide(listBoxActiveKey, markedId);

useShortcuts(translate("core.frontend.list.box.menus_and_lists"), [
    { keys: ["↑", "↓"], does: translate("core.frontend.list.box.move_between_items") },
    { keys: ["Enter"], does: translate("core.frontend.list.box.choose_the_active_item") },
]);

onMounted(keepAnActiveOption);
onUpdated(keepAnActiveOption);

// ----------[ Methods ]----------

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

function moveActive(step: 1 | -1): void {
    controlKeys(new KeyboardEvent("keydown", { key: step === 1 ? "ArrowDown" : "ArrowUp" }));
}

function chooseActive(): void {
    controlKeys(new KeyboardEvent("keydown", { key: "Enter" }));
}

// ----------[ Exports ]----------

defineExpose({
    controlKeys,
    moveActive,
    chooseActive,
});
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
