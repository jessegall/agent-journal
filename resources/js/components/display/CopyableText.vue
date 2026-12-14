<script setup lang="ts">
import { useCopy } from "@shared/useCopy";
import { translate } from "@shared/translate";
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * A short text to use elsewhere, such as a line to run, with Copy beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <span class="inline-flex items-center gap-2" data-copyable-text>
        <code class="font-mono text-small text-text" v-text="text" />
        <SecondaryButton size="small" @click="copy(text)">
            {{
                outcome === "copied"
                    ? translate("core.frontend.display.copyable_text.copied")
                    : translate("core.frontend.display.copyable_text.copy")
            }}
        </SecondaryButton>
    </span>
</template>
