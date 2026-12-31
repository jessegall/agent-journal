<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * A value to take along: read-only, selected when pressed, with a button that copies it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: string;
    label: string;
    copyLabel: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <div class="flex items-center gap-2">
        <Input
            :model-value="props.value"
            readonly
            autocomplete="off"
            class="min-w-0 flex-1"
            :aria-label="props.label"
            data-copy-field-text
            @focus="(event: FocusEvent) => (event.target as HTMLInputElement).select()"
        />
        <SecondaryButton data-copy-field-copy @click="copy(props.value)">
            {{ outcome === "copied" ? translate("artifacts.frontend.review.copied") : props.copyLabel }}
        </SecondaryButton>
    </div>
</template>
