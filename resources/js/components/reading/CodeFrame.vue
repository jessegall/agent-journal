<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * The frame of a code example: a bar with its name or its choices and Copy, over the code. On a phone it runs from edge to
 * edge.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label?: string;
    text: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const isCopied = computed(() => outcome.value === "copied");
const copyLabel = computed(() =>
    translate(isCopied.value ? "core.frontend.display.copyable_text.copied" : "core.frontend.words.copy"),
);
</script>

<template>
    <figure
        class="m-0 overflow-hidden rounded-card border border-line bg-(--scheme-code-bg,var(--color-bg-2)) text-(--scheme-code-text,inherit) max-[760px]:-mx-4 max-[760px]:rounded-none max-[760px]:border-x-0"
        data-code-frame
    >
        <figcaption
            class="flex h-9 items-center gap-4 border-b border-line pr-2 pl-3.5 max-[760px]:h-11 max-[760px]:pl-4"
        >
            <template v-if="label">
                <span class="min-w-0 flex-1 truncate text-small text-text-2">{{ label }}</span>
            </template>
            <div role="tablist" class="flex h-full min-w-0 items-center gap-4 overflow-x-auto empty:hidden">
                <slot name="tabs" />
            </div>
            <span class="ml-auto inline-flex flex-none">
                <IconButton :icon="isCopied ? 'tick' : 'copy'" :label="copyLabel" @click="copy(props.text)" />
            </span>
        </figcaption>
        <div class="px-3.5 py-2 max-[760px]:px-4">
            <slot />
        </div>
    </figure>
</template>
