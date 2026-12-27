<script setup lang="ts">
import { computed } from "vue";
import CallLines from "@components/help/CallLines.vue";
import { answerLines, callText } from "@components/help/toolCall";
import CodeFrame from "@components/reading/CodeFrame.vue";
import { useToolShapes } from "@/composables/toolShapes";
import { translate } from "@shared/translate";
import type { ToolAnswerData } from "@/generated/types/core";

/**
 * An example of what a tool gives back, with the fields every answer has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    answer: ToolAnswerData;
}>();

// ----------[ Composables ]----------

const shapes = useToolShapes();

// ----------[ Computed ]----------

const lines = computed(() => answerLines(props.answer, shapes.value));
</script>

<template>
    <div data-tool-answer>
        <CodeFrame :label="translate('core.frontend.help.answer')" :text="callText(lines)">
            <CallLines :lines="lines" />
        </CodeFrame>
    </div>
</template>
