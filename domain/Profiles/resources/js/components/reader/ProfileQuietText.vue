<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import { TYPING_PAUSE, useProfileSave } from "../../composables/profileSaves";
import ProfileSaveMark from "./ProfileSaveMark.vue";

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

const { status, error, save } = useProfileSave();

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
    <label class="relative flex flex-col" :data-profile-text="name">
        <span class="sr-only">{{ label }}</span>
        <textarea
            v-model="words"
            rows="1"
            :placeholder="placeholder"
            :aria-invalid="error !== null || undefined"
            class="field-sizing-content resize-none rounded-control border border-transparent bg-transparent px-2 py-1 pr-20 text-text outline-none placeholder:text-text-4 hover:bg-hover focus:border-border-3 focus:bg-bg-2 aria-invalid:border-danger"
            :class="isTitle ? 'text-[22px] font-semibold' : 'text-field text-text-2'"
            @input="type"
            @blur="give"
        />
        <span class="absolute top-1.5 right-2"><ProfileSaveMark :status="status" /></span>
        <template v-if="error">
            <span role="alert" class="px-2 text-badge text-danger" data-profile-error>{{ error }}</span>
        </template>
    </label>
</template>
