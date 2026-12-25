<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import Textarea from "@components/form/Textarea.vue";
import LinkedText from "@components/text/LinkedText.vue";

/**
 * Words of an automation that are changed where they stand, and saved once you leave them; Escape puts them back. Until
 * then the records they name are links.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: string;
    shownText?: string | null;
    label: string;
    isRequired?: boolean;
    maxlength?: number;
}>();

const emit = defineEmits<{
    change: [value: string];
}>();

// ----------[ State ]----------

const words = ref(props.value);
const isWriting = ref(false);
const field = useTemplateRef<InstanceType<typeof Textarea>>("field");

// ----------[ Computed ]----------

const isShown = computed(
    () => !isWriting.value && typeof props.shownText === "string" && props.shownText !== props.value,
);

// ----------[ Watchers ]----------

watch(
    () => props.value,
    (value) => (words.value = value),
);

// ----------[ Methods ]----------

async function write(event: Event): Promise<void> {
    if (event.target instanceof HTMLElement && event.target.closest("a")) return;

    isWriting.value = true;
    await nextTick();
    field.value?.focus();
}

function save(): void {
    isWriting.value = false;

    const isEmptied = props.isRequired && words.value.trim() === "";

    if (isEmptied) words.value = props.value;
    if (words.value !== props.value) emit("change", words.value);
}

function putBack(event: KeyboardEvent): void {
    words.value = props.value;
    (event.currentTarget as HTMLTextAreaElement).blur();
}
</script>

<template>
    <template v-if="isShown">
        <div
            role="textbox"
            tabindex="0"
            :aria-label="label"
            class="w-full cursor-text wrap-anywhere whitespace-pre-wrap outline-none"
            @click="write"
            @keydown.enter="write"
        >
            <LinkedText :text="shownText!" />
        </div>
    </template>
    <template v-else>
        <Textarea
            ref="field"
            v-model="words"
            bare
            grows
            size="inherit"
            :rows="1"
            :aria-label="label"
            :maxlength="maxlength"
            class="block w-full"
            @blur="save"
            @keydown.esc.stop="putBack"
        />
    </template>
</template>
