<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * A quiet Add button that opens one line of fields in place, such as a folder or a check's name and command; Add or
 * Enter gives what is written once every field is filled, and Cancel or Escape closes the line.
 */

// ----------[ Types ]----------

export type EntryField = {
    label: string;
    placeholder: string;
};

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    fields: readonly EntryField[];
}>();

const emit = defineEmits<{
    add: [values: string[]];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const values = ref<string[]>([]);

// ----------[ Methods ]----------

function open(): void {
    values.value = props.fields.map(() => "");
    isOpen.value = true;
}

function give(): void {
    const filled = values.value.map((value) => value.trim());

    if (filled.some((value) => value === "")) return;

    emit("add", filled);
    isOpen.value = false;
}
</script>

<template>
    <template v-if="isOpen">
        <div class="flex items-center gap-1.5" data-profile-entry @keydown.esc="isOpen = false">
            <template v-for="(field, position) in fields" :key="field.label">
                <Input
                    v-model="values[position]"
                    size="sm"
                    class="min-w-0 flex-1"
                    :aria-label="field.label"
                    :placeholder="field.placeholder"
                    :autofocus="position === 0"
                    @keydown.enter.prevent="give"
                />
            </template>
            <SecondaryButton size="small" @click="give">
                {{ translate("profiles.frontend.profile_entry.add") }}
            </SecondaryButton>
            <IconButton
                icon="close"
                size="sm"
                :label="translate('profiles.frontend.profile_entry.cancel')"
                @click="isOpen = false"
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
