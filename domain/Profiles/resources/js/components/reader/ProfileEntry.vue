<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * A quiet Add button that opens one line of fields in place, such as a folder or a check's name and command. Add or
 * Enter gives what is written once every field is filled, and names the fields that are not. The line keeps its text
 * until the one who gets it closes it, as a refusal leaves it to be corrected; Cancel or Escape closes it too.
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
</script>

<template>
    <template v-if="isOpen">
        <div class="flex items-start gap-1.5" data-profile-entry @keydown.esc="close">
            <template v-for="(field, position) in fields" :key="field.label">
                <div class="flex min-w-0 flex-1 flex-col">
                    <Input
                        ref="inputs"
                        v-model="values[position]"
                        size="sm"
                        :aria-label="field.label"
                        :placeholder="field.placeholder"
                        :invalid="isGiven && isMissing(position)"
                        :autofocus="position === 0"
                        @keydown.enter.prevent="give"
                    />
                    <template v-if="isGiven && isMissing(position)">
                        <FieldNote tone="error" role="alert" data-profile-entry-missing>
                            {{ translate("profiles.frontend.profile_entry.missing", { field: field.label }) }}
                        </FieldNote>
                    </template>
                </div>
            </template>
            <SecondaryButton size="small" @click="give">
                {{ translate("profiles.frontend.profile_entry.add") }}
            </SecondaryButton>
            <IconButton
                icon="close"
                size="sm"
                :label="translate('profiles.frontend.profile_entry.cancel')"
                @click="close"
            />
        </div>
    </template>
    <template v-else>
        <GhostButton size="small" class="self-start" data-profile-entry-open @click="open">
            <Icon name="plus" :size="13" />
            {{ label }}
        </GhostButton>
    </template>
</template>
