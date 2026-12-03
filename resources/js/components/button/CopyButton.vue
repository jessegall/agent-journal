<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import { useCopy } from "@shared/clipboard";
import { computed } from "vue";

/**
 * A small Copy button that copies the text it is given and says Copied or Not copied after; its label names what it
 * copies for a screen reader.
 */
const props = defineProps<{ text: string; label: string }>();

const { result, copy } = useCopy();

const word = computed(() => ({ none: "Copy", copied: "Copied", refused: "Not copied" })[result.value]);
</script>

<template>
    <Button
        variant="bare"
        type="button"
        class="inline-flex h-5 items-center gap-1 rounded-control px-1.25 text-badge text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        :aria-label="props.label"
        @click="copy(props.text)"
    >
        <Icon name="copy" :size="13" />
        {{ word }}
    </Button>
</template>
