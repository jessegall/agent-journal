<script setup lang="ts">
import CenteredState from "@components/layout/CenteredState.vue";
import { computed, useSlots } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import StepBars from "@components/feedback/StepBars.vue";
import ActionCard from "@components/list/ActionCard.vue";
import { router } from "@inertiajs/vue3";
import { useAppearance } from "@/composables/useAppearance";
import { setupSlide } from "@/layouts/setupSlide";
import type { SetupHeaderData, SetupOptionData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The setup frame as the server configures it: the bar with its name, stage dots and header slot, then the page's
 * mark, title, line, option cards, content and buttons, sliding in from their side. Leading buttons sit after Back,
 * action buttons beside the primary one, and a form page makes the column a form that Enter submits.
 */
const props = withDefaults(
    defineProps<{
        header: SetupHeaderData;
        layout: SetupStepLayoutData;
        isForm?: boolean;
        isPending?: boolean;
        pendingLabel?: string;
        isDisabled?: boolean;
    }>(),
    { isForm: false, isPending: false, pendingLabel: undefined, isDisabled: false },
);
const emit = defineEmits<{ primary: []; option: [option: SetupOptionData] }>();

// The setup shows before the shell does, so it follows the chosen light or dark itself.
useAppearance();

const slots = useSlots();
// Back alone never takes a row of its own: it sits below the column, so a page without a way on keeps its height.
const hasActions = computed(() => primary.value !== undefined || slots.actions !== undefined);
const buttonBarClasses = computed(() => {
    if (!hasActions.value) return "absolute top-full left-0 mt-5";

    return props.layout.isCentred ? "w-full justify-center" : "w-full";
});
const columnElement = computed(() => (props.isForm ? "form" : "div"));
const primaryType = computed(() => (props.isForm ? "submit" : "button"));
const slide = setupSlide.transitionTo(props.header.stage);
const skip = computed(() => props.header.skip);
const back = computed(() => props.layout.back);
const primary = computed(() => props.layout.primary);

// A card with an address goes there; the page acts on any other.
function choose(option: SetupOptionData): void {
    if (option.href === null) {
        emit("option", option);

        return;
    }

    router.visit(option.href);
}

function pressPrimary(): void {
    if (props.isForm) return;

    emit("primary");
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
            <template v-if="skip !== undefined && skip.href !== null">
                <Button variant="ghost" size="sm" :href="{ url: skip.href, method: 'post' }" data-setup-skip>{{
                    skip.label
                }}</Button>
            </template>
        </header>
        <CenteredState element="main">
            <Transition appear :name="slide">
                <component
                    :is="columnElement"
                    class="relative mt-6 mb-[52px] flex w-[calc(100%-32px)] flex-col gap-5"
                    :class="[
                        layout.isWide ? 'max-w-[560px]' : 'max-w-[520px]',
                        layout.isCentred ? 'items-center text-center' : '',
                    ]"
                    :novalidate="isForm || undefined"
                    data-setup-column
                    @submit.prevent="emit('primary')"
                >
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
                        <nav class="flex w-full flex-col gap-2.5" :aria-label="layout.title" data-setup-options>
                            <template v-for="option in layout.options" :key="option.choice">
                                <ActionCard
                                    :icon="option.icon"
                                    :title="option.title"
                                    :line="option.line"
                                    :data-setup-option="option.choice"
                                    @click="choose(option)"
                                />
                            </template>
                        </nav>
                    </template>
                    <slot />
                    <template v-if="hasActions || back !== undefined">
                        <div class="flex items-center gap-2" :class="buttonBarClasses" data-setup-actions>
                            <template v-if="back !== undefined">
                                <Button
                                    variant="ghost"
                                    :disabled="isPending"
                                    data-setup-back
                                    @click="setupSlide.goBack(back.href ?? '')"
                                >
                                    <template #icon><Icon name="chevron-back" :size="14" /></template>
                                    {{ back.label }}
                                </Button>
                            </template>
                            <slot name="leading" />
                            <template v-if="hasActions && !layout.isCentred">
                                <span class="flex-1" />
                            </template>
                            <slot name="actions" />
                            <template v-if="primary !== undefined">
                                <Button
                                    variant="primary"
                                    :type="primaryType"
                                    :pending="isPending"
                                    :disabled="isDisabled"
                                    :aria-label="isPending ? pendingLabel : undefined"
                                    data-setup-action
                                    @click="pressPrimary"
                                >
                                    {{ primary.label }}
                                </Button>
                            </template>
                        </div>
                    </template>
                </component>
            </Transition>
        </CenteredState>
    </div>
</template>

<style scoped>
.slide-forward-enter-active,
.slide-back-enter-active {
    transition:
        opacity 280ms cubic-bezier(0.2, 0.7, 0.2, 1),
        transform 280ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

.slide-forward-enter-from {
    opacity: 0;
    transform: translateX(24px);
}

.slide-back-enter-from {
    opacity: 0;
    transform: translateX(-24px);
}

@media (prefers-reduced-motion: reduce) {
    .slide-forward-enter-active,
    .slide-back-enter-active {
        transition: none;
    }
}
</style>
