<script setup lang="ts">
import { onMounted, useTemplateRef } from "vue";
import Input from "@components/form/Input.vue";
import { bookChapterLimits } from "@generated/types/books";

/**
 * The name of a chapter or a page while somebody types it: Enter or leaving the field keeps it, Escape does not.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    value: string;
}>();

const emit = defineEmits<{
    keep: [title: string];
    cancel: [];
}>();

// ----------[ State ]----------

const field = useTemplateRef<HTMLElement>("field");
let isDone = false;

// ----------[ Lifecycle ]----------

onMounted(() => inputOf(field.value)?.select());

// ----------[ Methods ]----------

function inputOf(element: HTMLElement | null): HTMLInputElement | null {
    return element?.querySelector("input") ?? null;
}

function finish(isKept: boolean): void {
    if (isDone) return;

    isDone = true;
    const title = inputOf(field.value)?.value.trim() ?? "";

    if (isKept && title !== "") emit("keep", title);
    else emit("cancel");
}
</script>

<template>
    <span ref="field" class="min-w-0 flex-1">
        <Input
            :model-value="props.value"
            :aria-label="label"
            :maxlength="bookChapterLimits.title"
            autofocus
            class="w-full px-1.5! text-body! max-[760px]:h-11.5 max-[760px]:text-[15px]!"
            data-contents-name
            @keydown.enter.prevent="finish(true)"
            @keydown.esc.stop.prevent="finish(false)"
            @blur="finish(true)"
        />
    </span>
</template>
