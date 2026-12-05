<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Button from "@components/button/Button.vue";
import StepBars from "@components/feedback/StepBars.vue";
import ActionCard from "@components/list/ActionCard.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";
import { dismiss, show } from "@/routes/setups";
import type { SetupActionData, SetupStepLayoutData } from "@generated/types/core";
import type { SetupCursorData } from "@generated/types/setups";

/**
 * One step of a setup as the server configures it: the setup's name, its stage dots and Not right now above the step's
 * title, line, option cards, content and buttons, with where to finish later at the bottom. A button or card with a
 * choice makes it; the primary button without one is handed to the page. A run that moves on opens its step.
 */
const props = defineProps<{ cursor: SetupCursorData; layout: SetupStepLayoutData }>();
const emit = defineEmits<{ act: [] }>();

const isDismissable = computed(() => !props.cursor.isLast);
const hasButtons = computed(() => props.layout.back !== undefined || props.layout.primary !== undefined);

watch(
    () => props.cursor.stepKey,
    (stepKey, shownStepKey) => {
        if (stepKey !== shownStepKey) router.visit(show(props.cursor.runId).url);
    },
);

function setAside(): void {
    router.post(dismiss(props.cursor.runId).url, { revision: props.cursor.revision });
}

function press(action: SetupActionData): void {
    if (action.choice === null) {
        emit("act");

        return;
    }

    chooseSetupStep(props.cursor, action.choice);
}
</script>

<template>
    <div class="relative flex min-h-dvh flex-col bg-bg text-text" data-setup-step>
        <header class="flex h-[52px] flex-none items-center gap-2.5 px-4">
            <span class="text-field font-medium text-text-2" data-setup-title>{{ cursor.setupTitle }}</span>
            <span class="flex-1" />
            <template v-if="cursor.stage !== null">
                <StepBars :count="cursor.stageCount" :step="cursor.stage" shape="dot" data-setup-dots />
            </template>
            <span class="flex-1" />
            <template v-if="isDismissable">
                <Button variant="ghost" size="sm" data-setup-dismiss @click="setAside">{{ cursor.dismissLabel }}</Button>
            </template>
        </header>
        <main class="flex min-h-0 flex-1 flex-col items-center justify-center px-4 pt-6 pb-[76px]">
            <div
                class="flex w-full flex-col gap-5"
                :class="[layout.isWide ? 'max-w-[560px]' : 'max-w-[520px]', layout.isCentred ? 'items-center text-center' : '']"
                data-setup-column
            >
                <slot name="mark" />
                <div class="flex flex-col gap-2" :class="layout.isCentred ? 'items-center text-center' : ''">
                    <h1 class="m-0 text-[24px] leading-[1.25] font-semibold tracking-[-0.01em] text-text">
                        {{ layout.title }}
                    </h1>
                    <p class="max-w-[52ch] text-(length:--text-card) text-text-2">{{ layout.line }}</p>
                </div>
                <template v-if="layout.options.length > 0">
                    <nav class="flex w-full flex-col gap-2.5" :aria-label="layout.title" data-setup-options>
                        <template v-for="option in layout.options" :key="option.choice">
                            <ActionCard
                                :icon="option.icon"
                                :title="option.title"
                                :line="option.line"
                                :data-setup-option="option.choice"
                                @click="chooseSetupStep(cursor, option.choice)"
                            />
                        </template>
                    </nav>
                </template>
                <slot />
                <template v-if="hasButtons || $slots.actions">
                    <div class="flex w-full items-center gap-2" :class="layout.isCentred ? 'justify-center' : ''" data-setup-actions>
                        <template v-if="layout.back !== undefined">
                            <Button variant="ghost" data-setup-back @click="press(layout.back)">
                                {{ layout.back.label }}
                            </Button>
                        </template>
                        <template v-if="!layout.isCentred">
                            <span class="flex-1" />
                        </template>
                        <slot name="actions" />
                        <template v-if="layout.primary !== undefined">
                            <Button variant="primary" data-setup-action @click="press(layout.primary)">
                                {{ layout.primary.label }}
                            </Button>
                        </template>
                    </div>
                </template>
            </div>
        </main>
        <template v-if="isDismissable">
            <p
                class="absolute inset-x-0 bottom-0 flex h-16 items-center justify-center text-small text-text-3"
                data-setup-foot
            >
                {{ layout.finishLaterLine }}
            </p>
        </template>
    </div>
</template>
