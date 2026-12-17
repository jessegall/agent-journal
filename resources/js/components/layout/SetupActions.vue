<script setup lang="ts">
import { computed, useSlots } from "vue";
import Icon from "@components/icon/Icon.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { setupSlide } from "@/layouts/setupSlide";
import { useSetupSubmission } from "@shared/setupSubmission";
import type { SetupStepLayoutData } from "@generated/types/core";

/**
 * The buttons at the end of a setup step: Back, what the page puts after it, and the way on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    isForm: boolean;
}>();

const emit = defineEmits<{
    primary: [];
}>();

// ----------[ Composables ]----------

const slots = useSlots();
const submission = useSetupSubmission();

// ----------[ Computed ]----------

const back = computed(() => props.layout.back);
const primary = computed(() => props.layout.primary);
const hasActions = computed(() => primary.value !== undefined || slots.actions !== undefined);

const buttonBarClasses = computed(() => {
    if (!hasActions.value) return "absolute top-full left-0 mt-5";

    return props.layout.isCentred ? "w-full justify-center" : "w-full";
});

// ----------[ Methods ]----------

function pressPrimary(): void {
    if (props.isForm) return;

    emit("primary");
}
</script>

<template>
    <template v-if="hasActions || back">
        <div class="flex items-center gap-2" :class="buttonBarClasses" data-setup-actions>
            <template v-if="back">
                <GhostButton
                    :disabled="submission.isPending"
                    data-setup-back
                    @click="setupSlide.goBack(back.href ?? '')"
                >
                    <Icon name="chevron-back" :size="14" />
                    {{ back.label }}
                </GhostButton>
            </template>
            <slot name="leading" />
            <template v-if="hasActions && !layout.isCentred">
                <span class="flex-1" />
            </template>
            <slot name="actions" />
            <template v-if="primary">
                <PrimaryButton
                    :type="isForm ? 'submit' : 'button'"
                    :pending="submission.isPending"
                    :disabled="submission.isDisabled"
                    :aria-label="submission.isPending ? submission.pendingLabel : undefined"
                    data-setup-action
                    @click="pressPrimary"
                >
                    {{ primary.label }}
                </PrimaryButton>
            </template>
        </div>
    </template>
</template>
