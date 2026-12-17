<script setup lang="ts">
import FramedButton from "@components/button/FramedButton.vue";
import { useCopy } from "@shared/useCopy";
import { translate } from "@shared/translate";

/**
 * Copy for a text: it says Copied for two seconds once the text is on the clipboard, on a light or a dark surface alike.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        text: string;
        copyLabel?: string;
        copiedLabel?: string;
    }>(),
    {
        copyLabel: () => translate("core.frontend.display.copyable_text.copy"),
        copiedLabel: () => translate("core.frontend.display.copyable_text.copied"),
    },
);

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <FramedButton
        size="small"
        colors="border-transparent text-current opacity-80 hover:bg-current/10 hover:opacity-100"
        data-copy-button
        @click="copy(props.text)"
    >
        {{ outcome === "copied" ? copiedLabel : copyLabel }}
    </FramedButton>
</template>
