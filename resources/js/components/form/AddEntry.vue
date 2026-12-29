<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * A quiet Add button, or one its caller draws elsewhere, that opens one line of fields in place, such as a folder.
 * Add or Enter gives what is written once every field is filled, and names the fields that are not.
 * The line keeps its text until the caller closes it, so a refused one can be corrected; Cancel or Escape closes it.
 */

// ----------[ Types ]----------

export type EntryField = {
    label: string;
    placeholder: string;
};

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        fields: readonly EntryField[];
        spread?: (values: string[]) => string[];
        isLarge?: boolean;
        isCode?: boolean;
        isButtonElsewhere?: boolean;
    }>(),
    {
        spread: (values: string[]) => values,
    },
);

const emit = defineEmits<{
    add: [values: string[], close: () => void];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const isGiven = ref(false);
const values = ref<string[]>([]);
const inputs = useTemplateRef<InstanceType<typeof Input>[]>("inputs");

// ----------[ Computed ]----------

const buttonSize = computed(() => (props.isLarge ? "touch" : "small"));

// ----------[ Methods ]----------

function open(): void {
    values.value = props.fields.map(() => "");
    isGiven.value = false;
    isOpen.value = true;
}

function close(): void {
    isOpen.value = false;
}

function isMissing(position: number): boolean {
    return (values.value[position] ?? "").trim() === "";
}

async function give(): Promise<void> {
    values.value = props.spread(values.value.map((value) => value.trim()));
    isGiven.value = true;

    const missing = props.fields.findIndex((_, position) => isMissing(position));

    if (missing === -1) {
        emit("add", values.value, close);

        return;
    }

    await nextTick();
    inputs.value?.[missing]?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    open,
});
</script>

<template>
    <template v-if="isOpen">
        <div class="flex items-start gap-1.5" :class="{ 'py-1': isLarge }" data-add-entry @keydown.esc="close">
            <template v-for="(field, position) in fields" :key="field.label">
                <div class="flex min-w-0 flex-1 flex-col">
                    <Input
                        ref="inputs"
                        v-model="values[position]"
                        :size="isLarge ? undefined : 'sm'"
                        :class="{ 'font-mono': isCode }"
                        :aria-label="field.label"
                        :placeholder="field.placeholder"
                        :invalid="isGiven && isMissing(position)"
                        :autofocus="position === 0"
                        @keydown.enter.prevent="give"
                    />
                    <template v-if="isGiven && isMissing(position)">
                        <FieldNote tone="error" role="alert" data-add-entry-missing>
                            {{ translate("core.frontend.add_entry.missing", { field: field.label }) }}
                        </FieldNote>
                    </template>
                </div>
            </template>
            <SecondaryButton :size="buttonSize" @click="give">
                {{ translate("core.frontend.add_entry.add") }}
            </SecondaryButton>
            <IconButton icon="close" size="sm" :label="translate('core.frontend.words.cancel')" @click="close" />
        </div>
    </template>
    <template v-else-if="!isButtonElsewhere">
        <GhostButton
            :size="buttonSize"
            class="self-start"
            :class="{ '-ml-2': isLarge }"
            data-add-entry-open
            @click="open"
        >
            <Icon name="plus" :size="13" />
            {{ label }}
        </GhostButton>
    </template>
</template>
