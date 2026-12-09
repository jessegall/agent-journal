<script setup lang="ts">
import { computed, useSlots } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import StepBars from "@components/feedback/StepBars.vue";
import ActionCard from "@components/list/ActionCard.vue";
import { usePage } from "@inertiajs/vue3";
import { slideDirectionOf } from "@/layouts/setupSlide";
import type { SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";
import type { SetupOptionData } from "@generated/types/setups";

/**
 * The setup frame as the server configures it: the bar with the setup's name, its stage dots and the header slot (a
 * setup's Skip), then the page's mark, title, line, option cards, content and buttons, which slide in from the side
 * they come from. Buttons of the leading slot sit after Back on the left, those of the actions slot beside the primary
 * one. A page that is a form makes the column a form, so Enter and the primary button submit it.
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
const emit = defineEmits<{ back: []; primary: []; option: [option: SetupOptionData] }>();

const slots = useSlots();
// Back alone never takes a row of its own: it sits below the column, so a page without a way on keeps its height.
const hasActions = computed(() => props.layout.primary !== undefined || slots.actions !== undefined);
const buttonBarClasses = computed(() => {
    if (!hasActions.value) return "absolute top-full left-0 mt-5";

    return props.layout.isCentred ? "w-full justify-center" : "w-full";
});
const columnElement = computed(() => (props.isForm ? "form" : "div"));
const primaryType = computed(() => (props.isForm ? "submit" : "button"));
const slide = slideDirectionOf(usePage().flash);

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
        </header>
        <main class="flex min-h-0 flex-1 flex-col items-center justify-center px-4 pt-6 pb-[52px]">
            <Transition appear :name="slide">
                <component
                    :is="columnElement"
                    class="relative flex w-full flex-col gap-5"
                    :class="[layout.isWide ? 'max-w-[560px]' : 'max-w-[520px]', layout.isCentred ? 'items-center text-center' : '']"
                    :novalidate="isForm || undefined"
                    data-setup-column
                    @submit.prevent="emit('primary')"
                >
                    <slot name="mark" />
                    <div class="flex flex-col gap-2" :class="layout.isCentred ? 'items-center text-center' : ''" data-setup-heading>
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
                                    @click="emit('option', option)"
                                />
                            </template>
                        </nav>
                    </template>
                    <slot />
                    <template v-if="hasActions || layout.back !== undefined">
                        <div class="flex items-center gap-2" :class="buttonBarClasses" data-setup-actions>
                            <template v-if="layout.back !== undefined">
                                <Button variant="ghost" :disabled="isPending" data-setup-back @click="emit('back')">
                                    <template #icon><Icon name="chevron-back" :size="14" /></template>
                                    {{ layout.back.label }}
                                </Button>
                            </template>
                            <slot name="leading" />
                            <template v-if="hasActions && !layout.isCentred">
                                <span class="flex-1" />
                            </template>
                            <slot name="actions" />
                            <template v-if="layout.primary !== undefined">
                                <Button
                                    variant="primary"
                                    :type="primaryType"
                                    :pending="isPending"
                                    :disabled="isDisabled"
                                    :aria-label="isPending ? pendingLabel : undefined"
                                    data-setup-action
                                    @click="pressPrimary"
                                >
                                    {{ layout.primary.label }}
                                </Button>
                            </template>
                        </div>
                    </template>
                </component>
            </Transition>
        </main>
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
