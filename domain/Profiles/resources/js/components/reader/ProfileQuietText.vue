<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileTextField from "./ProfileTextField.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import { TYPING_PAUSE } from "@shared/savedChange";

/**
 * One text of a profile, such as its name, that reads as plain words until it is pointed at or written in. What is
 * written saves a moment after the typing stops, or when the field is left; a blank text is not saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name: string;
    value: string;
    label: string;
    isTitle?: boolean;
    placeholder?: string;
}>();

// ----------[ State ]----------

const words = ref(props.value);
let timer: ReturnType<typeof setTimeout> | undefined;

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave(props.name);

// ----------[ Watchers ]----------

watch(
    () => props.value,
    (value) => (words.value = value),
);

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearTimeout(timer));

// ----------[ Methods ]----------

function type(): void {
    clearTimeout(timer);
    timer = setTimeout(give, TYPING_PAUSE);
}

function give(): void {
    clearTimeout(timer);
    const text = words.value.trim();

    if (text !== "" && text !== props.value) save({ [props.name]: text });
}
</script>

<template>
    <div class="relative flex flex-col" :data-profile-text="name">
        <ProfileTextField
            v-model="words"
            :label="label"
            :is-title="isTitle"
            :is-refused="error !== null"
            :placeholder="placeholder"
            class="pr-20"
            @input="type"
            @blur="give"
        />
        <span class="absolute top-1.5 right-2"><SaveMark :status="status" /></span>
        <ProfileError :text="error" class="px-2" />
    </div>
</template>
