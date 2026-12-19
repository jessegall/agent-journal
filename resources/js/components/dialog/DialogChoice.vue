<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupOptions from "@components/layout/SetupOptions.vue";
import DialogPageContent from "./DialogPageContent.vue";
import type { DialogChoiceData } from "@generated/types/core";

/**
 * A line with a card for each choice, which goes to its address, and a button that closes the dialog.
 */

// ----------[ Setup ]----------

defineProps<{
    choice: DialogChoiceData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function choose(option: DialogChoiceData["options"][number]): void {
    if (option.href === null) return;

    router.visit(option.href);
}
</script>

<template>
    <DialogPageContent :line="choice.line" :close-label="choice.closeLabel" data-dialog-choice>
        <SetupOptions class="px-4" :options="choice.options" :label="choice.line" @choose="choose" />
    </DialogPageContent>
</template>
