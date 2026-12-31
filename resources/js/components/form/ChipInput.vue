<script setup lang="ts">
import { ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";

/**
 * A field of small chips, each with a remove button, an Add input after them and the unit in a quiet addon at the end.
 * Enter or leaving the Add input adds what was typed, and a comma does where the field says so, Backspace in an empty Add input removes the last chip, and Escape
 * clears what was typed. It only notifies what was asked; the parent changes the items.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    items: readonly string[];
    label: string;
    unit?: string;
    invalid?: boolean;
    disabled?: boolean;
    isWide?: boolean;
    isCode?: boolean;
    addsOnComma?: boolean;
}>();

const emit = defineEmits<{
    add: [text: string];
    remove: [position: number];
    type: [];
}>();

// ----------[ State ]----------

const draft = ref("");

// ----------[ Methods ]----------

function add(): void {
    const text = draft.value.trim();

    if (text === "") return;

    draft.value = "";
    emit("add", text);
}

function press(event: KeyboardEvent): void {
    if (event.key === "Enter" || (props.addsOnComma && event.key === ",")) {
        event.preventDefault();
        add();
    }

    if (event.key === "Escape") {
        draft.value = "";
    }

    if (event.key === "Backspace" && draft.value === "" && props.items.length > 0) {
        emit("remove", props.items.length - 1);
    }
}

function write(text: string): void {
    draft.value = text;
    emit("type");
}
</script>

<template>
    <div
        class="input flex min-h-7.5 items-stretch overflow-hidden px-0 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus aria-invalid:focus-within:outline-danger"
        :class="[isWide ? 'w-full' : 'w-65', { 'opacity-45': disabled }]"
        :aria-invalid="invalid || undefined"
        role="group"
        :aria-label="label"
        data-chip-input
    >
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1 px-1.5 py-1">
            <template v-for="(item, position) in items" :key="`${position}-${item}`">
                <span
                    class="inline-flex h-5 items-center gap-0.5 rounded-[5px] bg-chip pr-0.5 pl-1.75 text-small text-text tabular-nums"
                    :class="{ 'font-mono': isCode }"
                    data-chip
                >
                    {{ item }}
                    <IconButton
                        icon="close"
                        size="xs"
                        :label="translate('core.frontend.form.chip_input.remove', { value: item })"
                        :disabled="disabled"
                        data-chip-remove
                        @click="emit('remove', position)"
                    />
                </span>
            </template>
            <Input
                :model-value="draft"
                bare
                :disabled="disabled"
                :placeholder="translate('core.frontend.form.chip_input.add')"
                :aria-label="translate('core.frontend.form.chip_input.add_to', { label })"
                class="h-5 min-w-9 flex-1 px-0.5 text-field"
                data-chip-add
                @update:model-value="write"
                @keydown="press"
                @blur="add"
            />
        </div>
        <template v-if="unit">
            <span
                class="flex flex-none items-center border-l border-border-2 bg-raised px-2.5 text-small whitespace-nowrap text-text-3"
            >
                {{ unit }}
            </span>
        </template>
    </div>
</template>
