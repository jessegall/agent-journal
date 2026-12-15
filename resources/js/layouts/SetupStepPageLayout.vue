<script setup lang="ts">
import SetupColumn from "@components/layout/SetupColumn.vue";
import SetupActions from "@components/layout/SetupActions.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import { computed } from "vue";
import StepBars from "@components/feedback/StepBars.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { router } from "@inertiajs/vue3";
import { useAppearance } from "@/composables/useAppearance";
import type { SetupHeaderData, SetupOptionData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The setup frame as the server configures it: the bar with its name, stage dots and header slot, then the page's
 * mark, title, line, option cards, content and buttons, sliding in from their side. Leading buttons sit after Back,
 * action buttons beside the primary one, and a form page makes the column a form that Enter submits.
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

// ----------[ Computed ]----------

const skip = computed(() => props.header.skip);

// ----------[ Lifecycle ]----------

useAppearance();

// ----------[ Methods ]----------

function choose(option: SetupOptionData): void {
    if (option.href === null) {
        emit("option", option);

        return;
    }

    router.visit(option.href);
}
</script>

<template>
    <div class="relative flex min-h-dvh flex-col bg-bg text-text" data-setup-step>
        <header class="flex h-[52px] flex-none items-center gap-2.5 px-4" data-setup-header>
            <span class="text-field font-medium text-text-2" data-setup-title>{{ header.title }}</span>
            <span class="flex-1" />
            <template v-if="header.stage !== null">
                <StepBars :count="header.stageCount" :step="header.stage" shape="dot" data-setup-dots />
            </template>
            <span class="flex-1" />
            <slot name="header" />
            <template v-if="skip && skip.href">
                <GhostButton size="small" :href="{ url: skip.href, method: 'post' }" data-setup-skip>
                    {{ skip.label }}
                </GhostButton>
            </template>
        </header>
        <CenteredState element="main">
            <SetupColumn :stage="header.stage" :layout="layout" :is-form="isForm" @submit="emit('primary')">
                <template v-if="layout.isFinished">
                    <OutcomeMark tone="good" large data-setup-finished-mark>
                        <Icon name="tick" :size="22" />
                    </OutcomeMark>
                </template>
                <slot name="mark" />
                <div
                    class="flex flex-col gap-2"
                    :class="layout.isCentred ? 'items-center text-center' : ''"
                    data-setup-heading
                >
                    <h1 class="m-0 text-[24px] leading-[1.25] font-semibold tracking-[-0.01em] text-text">
                        {{ layout.title }}
                    </h1>
                    <template v-if="layout.line !== ''">
                        <p class="max-w-[52ch] text-(length:--text-card) text-text-2">{{ layout.line }}</p>
                    </template>
                </div>
                <template v-if="layout.options.length > 0">
                    <SetupOptions :options="layout.options" :label="layout.title" @choose="choose" />
                </template>
                <slot />
                <SetupActions
                    :layout="layout"
                    :is-form="isForm"
                    :is-pending="isPending"
                    :is-disabled="isDisabled"
                    :pending-label="pendingLabel"
                    @primary="emit('primary')"
                >
                    <template v-if="$slots.leading" #leading><slot name="leading" /></template>
                    <template v-if="$slots.actions" #actions><slot name="actions" /></template>
                </SetupActions>
            </SetupColumn>
        </CenteredState>
    </div>
</template>
