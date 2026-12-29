<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { useId } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StepBars from "@components/feedback/StepBars.vue";
import IconTile from "@components/icon/IconTile.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import type {
    ExtensionSetupFrameData,
    SetupHeaderData,
    SetupOptionData,
    SetupStepLayoutData,
} from "@generated/types/core";
import { goToStep } from "@shared/nextStep";

/**
 * A step of an extension's setup inside the journal's frame: the path, its name and count of steps, the step in a card
 * with the page's own fields, and Later, Back and the way on below.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        header: SetupHeaderData;
        layout: SetupStepLayoutData;
        frame: ExtensionSetupFrameData;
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

// ----------[ Composables ]----------

const FORM_ID = useId();

// ----------[ Methods ]----------

function pressPrimary(): void {
    if (props.isForm) return;

    if (props.layout.primary?.href) goToStep(props.layout.primary);
    else emit("primary");
}

function choose(option: SetupOptionData): void {
    if (option.href || option.dialog) goToStep(option);
    else emit("option", option);
}
</script>

<template>
    <div class="flex min-h-full flex-col" data-extension-setup>
        <nav class="hidden h-9 items-center gap-1 px-settings pt-2 text-field text-text-3 @2xl/page:flex">
            <Link :href="frame.pathHref" class="hover:text-text">{{ frame.pathLabel }}</Link>
            <span aria-hidden="true">/</span>
            <span>{{ frame.here }}</span>
        </nav>
        <header class="mb-7 flex items-center gap-3.5 border-b border-line px-settings py-4.5">
            <IconTile icon="plug" />
            <div class="min-w-0 flex-1">
                <h1 class="m-0 text-title font-semibold text-text">{{ header.title }}</h1>
                <p class="m-0 text-body text-text-2">{{ frame.stepWord }}</p>
            </div>
            <template v-if="header.stage !== null">
                <StepBars :count="header.stageCount" :step="header.stage" />
            </template>
        </header>
        <div class="flex-1 px-settings pb-8">
            <component
                :is="isForm ? 'form' : 'div'"
                :id="FORM_ID"
                class="block max-w-140 rounded-card border border-border-2 p-6"
                :aria-label="header.title"
                :novalidate="isForm || undefined"
                data-extension-setup-step
                @submit.prevent="emit('primary')"
            >
                <h2 class="m-0 text-title font-semibold text-text">{{ layout.title }}</h2>
                <p class="mt-0 mb-4.5 text-body text-text-2">{{ layout.line }}</p>
                <template v-if="layout.options.length > 0">
                    <SetupOptions :options="layout.options" :label="layout.title" @choose="choose" />
                </template>
                <slot />
            </component>
        </div>
        <footer class="flex flex-wrap items-center gap-2 border-t border-line px-settings py-3">
            <span class="flex-1">
                <template v-if="header.skip && header.skip.href">
                    <GhostButton size="large" :href="{ url: header.skip.href, method: 'post' }" data-setup-skip>
                        {{ frame.laterLabel }}
                    </GhostButton>
                </template>
            </span>
            <template v-if="layout.back">
                <SecondaryButton size="large" :disabled="isPending" data-setup-back @click="goToStep(layout.back)">
                    {{ layout.back.label }}
                </SecondaryButton>
            </template>
            <template v-if="layout.primary">
                <PrimaryButton
                    size="large"
                    :type="isForm ? 'submit' : 'button'"
                    :form="isForm ? FORM_ID : undefined"
                    :pending="isPending"
                    :disabled="isDisabled"
                    :aria-label="isPending ? pendingLabel : undefined"
                    data-setup-action
                    @click="pressPrimary"
                >
                    {{ layout.primary.label }}
                </PrimaryButton>
            </template>
        </footer>
    </div>
</template>
