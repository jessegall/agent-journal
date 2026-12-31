<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SearchField from "@components/form/SearchField.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";

/**
 * The one search of the settings, in the page's header: it searches every section. The / key focuses it from anywhere
 * on the page but a field, Escape clears it, and its button clears what was typed.
 */

// ----------[ Setup ]----------

defineProps<{
    labels: { search: string; clear: string };
}>();

const words = defineModel<string>({ default: "" });

const FOCUS_KEY = "/";

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof SearchField>>("field");

// ----------[ Lifecycle ]----------

onMounted(() => document.addEventListener("keydown", focusOnKey));
onBeforeUnmount(() => document.removeEventListener("keydown", focusOnKey));

// ----------[ Methods ]----------

function focusOnKey(event: KeyboardEvent): void {
    if (event.key !== FOCUS_KEY || isTyping(event.target)) return;

    event.preventDefault();
    field.value?.focus();
}

function isTyping(target: EventTarget | null): boolean {
    return target instanceof HTMLElement && (target.isContentEditable || target.matches("input, textarea, select"));
}

function press(event: KeyboardEvent): void {
    if (event.key === "Escape") words.value = "";
}

function clear(): void {
    words.value = "";
    field.value?.focus();
}
</script>

<template>
    <SearchField
        ref="field"
        v-model="words"
        inset
        :label="labels.search"
        class="ml-auto w-full max-w-105 min-w-0"
        data-settings-search
        @keydown="press"
    >
        <template #end>
            <template v-if="words">
                <IconButton icon="close" size="sm" :label="labels.clear" data-settings-search-clear @click="clear" />
            </template>
            <template v-else>
                <KeyboardKey decorative class="mr-1 text-text-3">{{ FOCUS_KEY }}</KeyboardKey>
            </template>
        </template>
    </SearchField>
</template>
