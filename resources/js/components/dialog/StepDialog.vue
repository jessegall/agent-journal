<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, useTemplateRef, watch } from "vue";
import StepDialogFrame from "@components/dialog/StepDialogFrame.vue";
import FadeSwap from "@components/feedback/FadeSwap.vue";
import { pageComponent } from "@layouts/pageComponents";
import { focusFirstFieldOfDialog } from "@shared/firstField";
import { useDialog, type DialogValues } from "@shared/useDialog";
import type { PageComponentData, StepProgressData } from "@generated/types/core";

/**
 * The frame of a dialog of several steps, with one footer for its dots and the buttons of every step, which stays
 * while one step fades into the next. A dialog that made something the
 * page behind it takes, such as a project for a new agent, closes by itself and opens that page with it.
 */

// ----------[ Types ]----------

type StepValues = DialogValues & {
    dialogTitle: string;
    step: PageComponentData;
    shownStep: StepProgressData | null;
    closeValues: Record<string, string>;
};

// ----------[ Setup ]----------

const props = defineProps<{
    content?: StepValues;
}>();

// ----------[ State ]----------

const body = useTemplateRef<HTMLElement>("body");

// ----------[ Composables ]----------

const page = usePage<{ dialogValues?: string[] }>();
const { close } = useDialog();

// ----------[ Computed ]----------

const step = computed(() => (props.content ? pageComponent(props.content.step) : null));
const stepKey = computed(() => `${props.content?.openedAs.key}/${props.content?.openedAs.recordId ?? ""}`);

const isFinished = computed(() =>
    (page.props.dialogValues ?? []).some((name) => name in (props.content?.closeValues ?? {})),
);

// ----------[ Watchers ]----------

watch(isFinished, finish, { immediate: true });

// ----------[ Methods ]----------

function finish(): void {
    if (!isFinished.value) return;

    const values = props.content?.closeValues;

    close();
    router.visit(page.url, { data: values });
}

function takeCursor(): void {
    focusFirstFieldOfDialog(body.value);
}
</script>

<template>
    <StepDialogFrame :title="content?.dialogTitle" :progress="content?.shownStep" :step-key="stepKey">
        <FadeSwap class="h-full grid-rows-[minmax(0,1fr)]" :swap-key="stepKey">
            <div ref="body" class="h-full">
                <Suspense @resolve="takeCursor"><component :is="step" v-bind="content" /></Suspense>
            </div>
        </FadeSwap>
    </StepDialogFrame>
</template>
