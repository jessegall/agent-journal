<script setup lang="ts">
import PasswordDialog from "@components/dialog/PasswordDialog.vue";
import SetupColumn from "@components/layout/SetupColumn.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import StepBars from "@components/feedback/StepBars.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { useAppearance } from "@shared/useAppearance";
import type { SetupHeaderData, SetupOptionData, SetupStepLayoutData } from "@generated/types/core";
import { provideSetupSubmission } from "@shared/setupSubmission";

/**
 * The setup frame as the server configures it: the bar with its name, stage dots and header slot, then the step sliding
 * in from its side. The step is drawn from the layout with the page's content and buttons, or by the page's own
 * step component in the `step` slot, which draws the same step in a dialog too.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        header: SetupHeaderData;
        layout: SetupStepLayoutData;
        isForm?: boolean;
        isPending?: boolean;
        pendingLabel?: string;
        isDisabled?: boolean;
    }>(),
    {
        isForm: false,
        isPending: false,
        pendingLabel: undefined,
        isDisabled: false,
    },
);

const emit = defineEmits<{
    primary: [];
    option: [option: SetupOptionData];
}>();

// ----------[ Lifecycle ]----------

useAppearance();

provideSetupSubmission(() => ({
    isPending: props.isPending,
    pendingLabel: props.pendingLabel,
    isDisabled: props.isDisabled,
}));
</script>

<template>
    <div class="relative flex min-h-dvh flex-col bg-bg text-text" data-setup-step>
        <header class="grid h-[52px] flex-none grid-cols-[1fr_auto_1fr] items-center gap-2.5 px-4" data-setup-header>
            <span class="truncate text-[15px] font-semibold text-text" data-setup-title>{{ header.title }}</span>
            <span>
                <template v-if="header.stage !== null">
                    <StepBars :count="header.stageCount" :step="header.stage" shape="dot" data-setup-dots />
                </template>
            </span>
            <div class="flex justify-end">
                <slot name="header" />
                <template v-if="header.skip && header.skip.href">
                    <GhostButton size="small" :href="{ url: header.skip.href, method: 'post' }" data-setup-skip>
                        {{ header.skip.label }}
                    </GhostButton>
                </template>
            </div>
        </header>
        <SetupColumn :stage="header.stage" :layout="layout">
            <template v-if="$slots.step">
                <slot name="step" />
            </template>
            <template v-else>
                <SetupStepBody
                    :layout="layout"
                    :is-form="isForm"
                    @primary="emit('primary')"
                    @option="emit('option', $event)"
                >
                    <slot />
                    <template v-if="$slots.leading" #leading><slot name="leading" /></template>
                    <template v-if="$slots.actions" #actions><slot name="actions" /></template>
                </SetupStepBody>
            </template>
        </SetupColumn>
        <PasswordDialog />
    </div>
</template>
