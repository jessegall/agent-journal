<script setup lang="ts">
import { onMounted, useId, useTemplateRef } from "vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
import SetupActions from "@components/layout/SetupActions.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import type { NextStepData, SetupOptionData, SetupStepLayoutData } from "@generated/types/core";
import { goOnWhenKnown } from "@shared/goOnWhenKnown";
import { goToStep } from "@shared/nextStep";
import { stepHeadingSize } from "@/composables/stepHeading";

/**
 * A step of a setup as the server configures it, wherever it stands: its title, line, option cards, content and
 * buttons. A form step is a form that Enter submits, with the cursor in its first field; a step given the address it goes
 * on to goes there by itself, once; a step whose only way on is a card the page acts on takes it by itself.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        layout: SetupStepLayoutData;
        isForm?: boolean;
        nextStep?: NextStepData | null;
    }>(),
    {
        isForm: false,
        nextStep: null,
    },
);

const emit = defineEmits<{
    primary: [];
    option: [option: SetupOptionData];
}>();

const FIELDS = "input:not([type=hidden]):not([disabled]), textarea:not([disabled]), select:not([disabled])";

const HEADING_CLASSES = {
    page: "text-[24px] leading-[1.25] tracking-[-0.01em]",
    dialog: "text-card leading-snug",
} as const;

const LINE_CLASSES = {
    page: "text-(length:--text-card) text-text-2",
    dialog: "text-field text-text-3",
} as const;

const HEADING_SIZE = stepHeadingSize();

// ----------[ State ]----------

const body = useTemplateRef<HTMLElement>("body");

// ----------[ Composables ]----------

const FORM_ID = useId();

// ----------[ Lifecycle ]----------

goOnWhenKnown(() => props.nextStep);
onMounted(takeOnlyWay);
onMounted(focusFirstField);

// ----------[ Methods ]----------

function onlyActedWay(): SetupOptionData | null {
    const isOnlyWay = props.layout.options.length === 1 && !props.layout.primary;

    return isOnlyWay && isActedOn(props.layout.options[0]) ? props.layout.options[0] : null;
}

function takeOnlyWay(): void {
    const option = onlyActedWay();

    if (option) {
        choose(option);
    }
}

function focusFirstField(): void {
    body.value?.querySelector<HTMLElement>(FIELDS)?.focus();
}

function choose(option: SetupOptionData): void {
    if (isActedOn(option)) emit("option", option);
    else goToStep(option);
}

function isActedOn(option: SetupOptionData): boolean {
    return !option.href && !option.dialog;
}
</script>

<template>
    <component
        :is="isForm ? 'form' : 'div'"
        class="flex flex-col gap-5"
        :class="{
            'p-4': HEADING_SIZE === 'dialog',
            'items-center text-center': layout.isCentred,
            'min-h-full justify-center': layout.isCentred && HEADING_SIZE === 'dialog',
        }"
        :id="FORM_ID"
        ref="body"
        :novalidate="isForm || undefined"
        data-setup-body
        @submit.prevent="emit('primary')"
    >
        <template v-if="layout.isFinished">
            <OutcomeMark tone="good" large data-setup-finished-mark>
                <Icon name="tick" :size="22" />
            </OutcomeMark>
        </template>
        <div
            class="flex flex-col"
            :class="[HEADING_SIZE === 'dialog' ? 'gap-1' : 'gap-2', { 'items-center text-center': layout.isCentred }]"
            data-setup-heading
        >
            <h1 class="m-0 font-semibold text-text" :class="HEADING_CLASSES[HEADING_SIZE]">
                {{ layout.title }}
            </h1>
            <template v-if="layout.line !== ''">
                <p class="max-w-[52ch]" :class="LINE_CLASSES[HEADING_SIZE]">{{ layout.line }}</p>
            </template>
        </div>
        <template v-if="layout.options.length > 0">
            <SetupOptions :options="layout.options" :label="layout.title" @choose="choose" />
        </template>
        <slot />
        <SetupActions :layout="props.layout" :is-form="isForm" :form-id="FORM_ID" @primary="emit('primary')">
            <template v-if="$slots.leading" #leading><slot name="leading" /></template>
            <template v-if="$slots.actions" #actions><slot name="actions" /></template>
        </SetupActions>
    </component>
</template>
