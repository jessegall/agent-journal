<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import NumberedStep from "@components/list/NumberedStep.vue";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The steps of a sign-in with a code of the provider: copy it here, then enter it on the provider's page.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
    code: string;
    address?: string | null;
}>();
</script>

<template>
    <NumberedStep :number="1" :title="dialog.deviceCodeText">
        <div class="flex items-center gap-2">
            <p class="font-mono text-title tracking-[0.2em] text-text" data-device-code>{{ code }}</p>
            <CopyButton :text="code" data-copy-device-code />
        </div>
    </NumberedStep>
    <NumberedStep :number="2" :title="dialog.devicePageText">
        <template v-if="address">
            <SecondaryButton :href="address" class="self-start" data-open-sign-in>
                {{ dialog.openLinkLabel }}
            </SecondaryButton>
        </template>
        <div class="flex items-center gap-2 text-small text-text-3">
            <Spinner />
            {{ dialog.waitingText }}
        </div>
    </NumberedStep>
</template>
