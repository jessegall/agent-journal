<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted, useTemplateRef } from "vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
import SetupActions from "@components/layout/SetupActions.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import type { SetupOptionData, SetupStepLayoutData } from "@generated/types/core";
import { visitWhen } from "@shared/visitWhen";
import { stepHeadingSize } from "@/composables/stepHeading";

/**
 * A step of a setup as the server configures it, wherever it stands: its mark, title, line, option cards, content and
 * buttons. A form step is a form that Enter submits, with the cursor in its first field; a step given the address it goes
 * on to goes there by itself, once; a step whose only way on is a card the page acts on takes it by itself.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        layout: SetupStepLayoutData;
        isForm?: boolean;
        nextHref?: string | null;
    }>(),
    {
        isForm: false,
        nextHref: null,
    },
);

const emit = defineEmits<{
    primary: [];
    option: [option: SetupOptionData];
}>();

const FIELDS = "input:not([type=hidden]):not([disabled]), textarea:not([disabled]), select:not([disabled])";
const HEADING_CLASSES = {
    page: "text-[24px] leading-[1.25] tracking-[-0.01em]",
    dialog: "text-reader leading-snug",
} as const;

// ----------[ State ]----------

const body = useTemplateRef<HTMLElement>("body");

// ----------[ Composables ]----------

const headingSize = stepHeadingSize();

// ----------[ Lifecycle ]----------

visitWhen(hasNextHref, nextHrefOf);
onMounted(takeOnlyWay);
onMounted(focusFirstField);

// ----------[ Methods ]----------

function hasNextHref(): boolean {
    return Boolean(props.nextHref);
}

function nextHrefOf(): string {
    return props.nextHref ?? "";
}

function onlyActedWay(): SetupOptionData | null {
    const isOnlyWay = props.layout.options.length === 1 && !props.layout.primary;

    return isOnlyWay && props.layout.options[0].href === null ? props.layout.options[0] : null;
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
    if (option.href === null) {
        emit("option", option);

        return;
    }

    router.visit(option.href);
}
</script>

<template>
    <component
        :is="isForm ? 'form' : 'div'"
        class="flex flex-col gap-5"
        :class="layout.isCentred ? 'items-center text-center' : ''"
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
        <slot name="mark" />
        <div class="flex flex-col gap-2" :class="layout.isCentred ? 'items-center text-center' : ''" data-setup-heading>
            <h1 class="m-0 font-semibold text-text" :class="HEADING_CLASSES[headingSize]">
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
        <SetupActions :layout="props.layout" :is-form="isForm" @primary="emit('primary')">
            <template v-if="$slots.leading" #leading><slot name="leading" /></template>
            <template v-if="$slots.actions" #actions><slot name="actions" /></template>
        </SetupActions>
    </component>
</template>
