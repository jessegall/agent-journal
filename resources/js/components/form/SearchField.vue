<script setup lang="ts">
import { useSlots, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";

/**
 * Filters a list from a field at its top: a search icon and a borderless input that keeps focus while Up and Down move
 * the list's active row, Enter runs it and Escape closes. `controls` and `activeDescendant` name the list and its row;
 * an inset field holds one trailing control, such as a filter button, in its end slot.
 */
defineProps<{
    inset?: boolean;
    expanded?: boolean;
    label: string;
    placeholder?: string;
    controls?: string;
    activeDescendant?: string;
}>();
const value = defineModel<string>({ default: "" });
const emit = defineEmits<{ move: [step: 1 | -1]; run: []; focus: []; close: [] }>();

const slots = useSlots();
const anchor = useTemplateRef<HTMLElement>("anchor");
const input = useTemplateRef<InstanceType<typeof Input>>("input");
defineExpose({ anchor, focus: () => input.value?.focus() });

function press(event: KeyboardEvent): void {
    const actions: Record<string, () => void> = {
        ArrowDown: () => emit("move", 1),
        ArrowUp: () => emit("move", -1),
        Enter: () => emit("run"),
        Escape: () => emit("close"),
    };

    if (event.key in actions) {
        event.preventDefault();
        actions[event.key]();
    }
}
</script>

<template>
    <div ref="anchor" :class="inset ? 'relative flex items-center' : 'flex items-center gap-2 border-b border-line px-3 py-[9px] text-text-3'">
        <Icon name="search" :size="inset ? 13 : 'md'" :class="{ 'pointer-events-none absolute left-2.5 text-text-3': inset }" />
        <Input
            v-model="value"
            ref="input"
            :bare="!inset"
            :size="inset ? 'sm' : 'md'"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="expanded ?? true"
            :aria-label="label"
            :aria-controls="controls"
            :aria-activedescendant="activeDescendant"
            :placeholder="placeholder"
            autocomplete="off"
            :class="inset ? ['w-full pl-7', slots.end ? 'pr-[30px]' : ''] : 'flex-1'"
            @focus="emit('focus')" @keydown="press"
        />
        <template v-if="inset && $slots.end">
            <div class="absolute right-1 flex items-center">
                <slot name="end" />
            </div>
        </template>
    </div>
</template>
