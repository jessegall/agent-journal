<script setup lang="ts">
import { useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";

/**
 * Filters a list from a field at its top: a 14 px search icon and a borderless input, padding 9 12, a --line rule
 * below. The input keeps focus; Up and Down ask the list to move its active row, Enter to run it and Escape to close.
 * `controls` names the list's id and `activeDescendant` the active row's id.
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
            :class="inset ? 'w-full pl-7' : 'flex-1'"
            @focus="emit('focus')" @keydown="press"
        />
    </div>
</template>
