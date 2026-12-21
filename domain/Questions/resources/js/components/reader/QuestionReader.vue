<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import RecordReader from "@components/reader/RecordReader.vue";
import QuestionAnswer from "../QuestionAnswer.vue";
import type { QuestionShowPage } from "@generated/types/questions";

/**
 * A question beside its list: the record reader, with why it is asked and the field that answers it, the same as on
 * its card in the chat, in the main column.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<QuestionShowPage>, "reader" | "question">>();

defineOptions({
    inheritAttrs: false,
});

const RELOADED = ["reader", "record", "question", "results"];

// ----------[ Methods ]----------

function reload(): void {
    router.reload({ only: RELOADED, preserveErrors: true });
}
</script>

<template>
    <RecordReader :reader="reader" is-main-first>
        <template #main>
            <div class="px-6 pt-5 pb-7" data-question-page-answer>
                <QuestionAnswer :question="question" @changed="reload" />
            </div>
        </template>
    </RecordReader>
</template>
