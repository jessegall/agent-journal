<script setup lang="ts">
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useHostedActions } from "@/composables/usePageActions";
import { translate } from "@shared/translate";
import type { ImageRepairData } from "../../../../../Toolkits/resources/js/exports/types";

/**
 * What can be done about an image that is not whole: Retry, the way back to the Save before, and under Details what was
 * printed.
 */

// ----------[ Setup ]----------

defineProps<{
    repair: ImageRepairData;
}>();

defineEmits<{
    restore: [number: number];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <div data-image-repair>
        <div class="flex flex-wrap gap-2">
            <SecondaryButton data-image-retry @click="choose(repair.retry)">
                {{ repair.retry.label }}
            </SecondaryButton>
            <template v-if="repair.previousSave">
                <GhostButton data-image-earlier @click="$emit('restore', repair.previousSave)">
                    {{ translate("toolkits.frontend.image.earlier", { number: repair.previousSave }) }}
                </GhostButton>
            </template>
            <template v-if="repair.output">
                <GhostButton :aria-expanded="isOpen" data-image-details @click="isOpen = !isOpen">
                    {{ translate("toolkits.frontend.image.details") }}
                </GhostButton>
            </template>
        </div>
        <template v-if="isOpen">
            <div class="mt-3.5 flex max-h-80 flex-col overflow-hidden rounded-field">
                <TerminalScreen :content="repair.output">
                    <pre class="px-3 py-2 whitespace-pre-wrap" data-image-output v-text="repair.output" />
                </TerminalScreen>
            </div>
        </template>
    </div>
</template>
