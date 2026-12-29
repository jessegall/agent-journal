<script setup lang="ts">
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileTextField from "./ProfileTextField.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import { useTypedText } from "@shared/useTypedText";

/**
 * One text of a profile, such as its name, that reads as plain words until it is pointed at or written in. What is
 * written saves a moment after the typing stops, or when the field is left; a blank text is saved only where it may be.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name: string;
    value: string;
    label: string;
    isTitle?: boolean;
    placeholder?: string;
    maxlength?: number;
    allowsBlank?: boolean;
}>();

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave(props.name);
const { typed, give, giveSoon } = useTypedText(() => props.value, change);

// ----------[ Methods ]----------

function change(text: string): void {
    if (text !== "" || props.allowsBlank) save({ [props.name]: text });
}
</script>

<template>
    <div class="relative flex flex-col" :data-profile-text="name">
        <ProfileTextField
            v-model="typed"
            :label="label"
            :is-title="isTitle"
            :is-refused="error !== null"
            :placeholder="placeholder"
            :maxlength="maxlength"
            class="pr-20"
            @input="giveSoon"
            @blur="give"
        />
        <span class="absolute top-1.5 right-2"><SaveMark :status="status" /></span>
        <ProfileError :text="error" class="px-2" />
    </div>
</template>
