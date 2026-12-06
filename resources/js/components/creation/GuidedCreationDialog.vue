<script setup lang="ts">
import InlineLoading from "@components/feedback/InlineLoading.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import { computed, nextTick, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import ChipButton from "@components/button/ChipButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Textarea from "@components/form/Textarea.vue";
import type { DraftQuestionData } from "@/generated/types/core";
import type { DraftedRecordData } from "@/generated/types/all";
import { useDraftRequests } from "./draftRequests";
import { useGuidedCreation } from "./guidedCreation";
import HintText from "@components/Text/HintText.vue";

/**
 * The guided way to start a record: the draft producer's questions one at a time with suggested answers and free text,
 * then the drafting, which keeps every answer on failure, and Open the draft, which hands the fields back. Nothing is
 * saved here.
 */
const { request, end } = useGuidedCreation();
const { cancel, readQuestions, draftFrom } = useDraftRequests();
const stage = ref<"loading" | "asking" | "drafting" | "failed" | "ready">("loading");
const questions = ref<DraftQuestionData[]>([]);
const replies = ref<string[]>([]);
const typed = ref("");
const draft = ref<DraftedRecordData | null>(null);
const isTyping = ref(false);
const root = ref<HTMLElement | null>(null);

const step = computed(() => replies.value.length);
const question = computed(() => questions.value[step.value]);

watch(request, async (requested) => {
    cancel();
    questions.value = [];
    replies.value = [];
    typed.value = "";
    draft.value = null;

    if (requested === null) {
        return;
    }

    stage.value = "loading";

    try {
        const answer = await readQuestions(requested.noun);

        if (request.value !== requested) return;
        questions.value = answer.questions;
        stage.value = "asking";
    } catch {
        if (request.value === requested) stage.value = "failed";
    }
});

function choose(suggestion: string): void {
    isTyping.value = false;
    void reply(suggestion);
}

async function reply(text: string): Promise<void> {
    const given = text.trim();

    if (given === "") {
        return;
    }

    replies.value = [...replies.value, given];
    typed.value = "";

    if (replies.value.length < questions.value.length) {
        await focusReply();

        return;
    }

    await makeDraft();
}

async function focusReply(): Promise<void> {
    await nextTick();
    const target = isTyping.value ? "textarea" : "[data-first-suggestion]";

    root.value?.parentElement?.querySelector<HTMLElement>(target)?.focus();
}

async function makeDraft(): Promise<void> {
    const requested = request.value;

    if (requested === null) {
        return;
    }

    stage.value = "drafting";
    await nextTick();
    document.querySelector<HTMLElement>('[role="dialog"]')?.focus();

    try {
        const answer = await draftFrom(requested.noun, replies.value);

        if (request.value !== requested) return;
        draft.value = answer;
        stage.value = "ready";
        await nextTick();
        document.querySelector<HTMLElement>("[data-open-draft]")?.focus();
    } catch {
        if (request.value === requested) stage.value = "failed";
    }
}

function retry(): void {
    if (questions.value.length > 0) {
        void makeDraft();

        return;
    }

    const requested = request.value;

    if (requested !== null) {
        request.value = { ...requested };
    }
}

function changeLastReply(): void {
    typed.value = replies.value.at(-1) ?? "";
    replies.value = replies.value.slice(0, -1);
    stage.value = "asking";
    void focusReply();
}

function openDraft(): void {
    if (request.value !== null && draft.value !== null) {
        request.value.onDraft(draft.value);
    }

    end();
}
</script>

<template>
    <Dialog
        :open="request !== null"
        :title="`Start a ${request?.noun ?? 'record'} with questions`"
        initial-focus="[data-first-suggestion]"
        @close="end"
    >
        <div ref="root" class="flex flex-col gap-3" :aria-busy="stage === 'drafting' || stage === 'loading'">
            <template v-if="stage === 'loading'">
                <div class="flex flex-col gap-3" aria-busy="true" aria-label="Reading the questions">
                    <SkeletonBar height="argument" width="80px" />
                    <SkeletonBar height="item" width="84%" />
                    <div class="flex flex-wrap gap-2">
                        <SkeletonBar height="tall" width="96px" />
                        <SkeletonBar height="tall" width="74px" />
                        <SkeletonBar height="tall" width="112px" />
                    </div>
                    <div class="min-h-20 rounded-field border border-line p-3">
                        <SkeletonBar height="item" width="46%" />
                    </div>
                    <SkeletonBar height="tall" width="56px" />
                </div>
            </template>
            <template v-else-if="stage === 'asking' && question !== undefined">
                <HintText>Question {{ step + 1 }} of {{ questions.length }}</HintText>
                <p class="text-text">{{ question.prompt }}</p>
                <div class="flex flex-wrap gap-2">
                    <template v-for="(suggestion, index) in question.suggestions" :key="suggestion">
                        <ChipButton
                            size="md"
                            shape="pill"
                            :data-first-suggestion="index === 0 ? '' : undefined"
                            @click="choose(suggestion)"
                            >{{ suggestion }}</ChipButton
                        >
                    </template>
                </div>
                <Textarea v-model="typed" :rows="3" @input="isTyping = true" />
                <div class="flex items-center gap-2">
                    <Button variant="primary" :disabled="typed.trim() === ''" @click="reply(typed)">Next</Button>
                    <template v-if="step > 0">
                        <Button variant="ghost" @click="changeLastReply">Change the last answer</Button>
                    </template>
                </div>
            </template>
            <template v-else-if="stage === 'drafting'">
                <InlineLoading>Drafting</InlineLoading>
            </template>
            <template v-else-if="stage === 'failed'">
                <p role="alert" class="text-text">
                    {{
                        questions.length === 0
                            ? "The questions could not be read."
                            : "The draft could not be made. Your answers are kept."
                    }}
                </p>
                <div class="flex items-center gap-2">
                    <Button variant="primary" @click="retry">Retry</Button>
                    <template v-if="step > 0">
                        <Button variant="ghost" @click="changeLastReply">Change the last answer</Button>
                    </template>
                </div>
            </template>
            <template v-else-if="stage === 'ready' && draft !== null">
                <p class="text-text">The draft is ready. Drafted by {{ draft.agent }}.</p>
                <div>
                    <Button variant="primary" data-open-draft @click="openDraft">Open the draft</Button>
                </div>
            </template>
        </div>
        <template #footer>
            <Button variant="ghost" @click="end">Cancel</Button>
        </template>
    </Dialog>
</template>
