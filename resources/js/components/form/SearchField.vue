<script setup lang="ts">
import { computed, onBeforeUnmount, useAttrs, useSlots, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";

/**
 * The one search bar: a faint search icon inside the field, and in an inset field one trailing control, such as a
 * filter button, in its end slot. With `controls` it drives a list as a combobox: Up and Down move the list's active
 * row, Enter runs it and Escape closes. With `searchDelay` it notifies `search` with the words once typing stops.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    inset?: boolean;
    plain?: boolean;
    expanded?: boolean;
    label: string;
    placeholder?: string;
    controls?: string;
    activeDescendant?: string;
    searchDelay?: number;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    move: [step: 1 | -1];
    run: [];
    focus: [];
    close: [];
    search: [words: string];
}>();

const value = defineModel<string>({ default: "" });

// ----------[ State ]----------

const anchor = useTemplateRef<HTMLElement>("anchor");
const input = useTemplateRef<InstanceType<typeof Input>>("input");
let timer: number | undefined;

// ----------[ Composables ]----------

const slots = useSlots();
const attrs = useAttrs();

// ----------[ Computed ]----------

const isCombobox = computed(() => props.controls !== undefined);
const inputAttributes = computed(() => Object.fromEntries(Object.entries(attrs).filter(isInputAttribute)));

const fieldLook = computed(() => {
    if (!props.inset) {
        return "flex-1";
    }

    return slots.end ? "w-full pl-7 pr-[30px]" : "w-full pl-7";
});

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => window.clearTimeout(timer));

// ----------[ Methods ]----------

function isInputAttribute([name]: [string, unknown]): boolean {
    return name !== "class";
}

function notifySearch(): void {
    if (props.searchDelay === undefined) {
        return;
    }

    window.clearTimeout(timer);
    timer = window.setTimeout(() => emit("search", value.value), props.searchDelay);
}

function press(event: KeyboardEvent): void {
    const actions: Record<string, () => void> = {
        ArrowDown: () => emit("move", 1),
        ArrowUp: () => emit("move", -1),
        Enter: () => emit("run"),
        Escape: () => emit("close"),
    };

    if (isCombobox.value && event.key in actions) {
        event.preventDefault();
        actions[event.key]();
    }
}

// ----------[ Exports ]----------

defineExpose({
    anchor,
    focus: () => input.value?.focus(),
});
</script>

<template>
    <div
        ref="anchor"
        :class="[
            inset ? 'relative flex items-center' : 'flex items-center gap-2',
            { 'border-b border-line px-3 py-[9px]': !inset && !plain },
            attrs.class,
        ]"
        data-search-field
    >
        <Icon
            name="search"
            :size="inset ? 13 : 'md'"
            class="text-text-4/60"
            :class="{ 'pointer-events-none absolute left-2.5': inset }"
            data-search-icon
        />
        <Input
            v-bind="inputAttributes"
            v-model="value"
            ref="input"
            :bare="!inset"
            :size="inset ? 'sm' : 'md'"
            :role="isCombobox ? 'combobox' : undefined"
            :aria-autocomplete="isCombobox ? 'list' : undefined"
            :aria-expanded="isCombobox ? (expanded ?? true) : undefined"
            :aria-label="label"
            :aria-controls="controls"
            :aria-activedescendant="activeDescendant"
            :placeholder="placeholder ?? label"
            autocomplete="off"
            :class="fieldLook"
            @focus="emit('focus')"
            @keydown="press"
            @input="notifySearch"
        />
        <template v-if="inset && $slots.end">
            <div class="absolute right-1 flex items-center">
                <slot name="end" />
            </div>
        </template>
    </div>
</template>
