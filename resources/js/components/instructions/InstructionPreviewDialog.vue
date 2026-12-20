<script setup lang="ts">
import { computed, ref } from "vue";
import LoadingFade from "@components/feedback/LoadingFade.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import Select from "@components/form/Select.vue";
import InstructionPreview from "@components/instructions/InstructionPreview.vue";
import type { InstructionPreviewData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * The preview of exactly what an agent reads, with a choice of the agent; read when the dialog opens and again when
 * another agent is chosen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    preview?: InstructionPreviewData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("core.frontend.instructions.instruction_preview_dialog.title");
const READING = translate("core.frontend.instructions.instruction_preview_dialog.reading");
const AGENT = translate("core.frontend.instructions.instruction_preview_dialog.agent");
const CLOSE = translate("core.frontend.instructions.instruction_preview_dialog.close");

// ----------[ State ]----------

const chosenAgentId = ref<string | null>(null);

// ----------[ Computed ]----------

const values = computed(() => valuesOf(chosenAgentId.value));

const isPreviewOfChosenAgent = computed(
    () => chosenAgentId.value === null || props.preview?.agentId === chosenAgentId.value,
);

// ----------[ Methods ]----------

function valuesOf(agentId: string | null): Record<string, string> {
    return agentId === null ? {} : { agent: agentId };
}
</script>

<template>
    <ReadingDialog
        :title="TITLE"
        only="preview"
        :values="values"
        :waiting-text="READING"
        :close-label="CLOSE"
        size="lg"
        @close="emit('close')"
    >
        <template v-if="preview" #default="{ isReading }">
            <div class="space-y-3 px-5 py-4">
                <template v-if="preview.agents.length > 0">
                    <Select
                        :model-value="chosenAgentId ?? preview.agentId"
                        :options="preview.agents"
                        :placeholder="AGENT"
                        @update:model-value="chosenAgentId = $event"
                    />
                </template>
                <LoadingFade :loading="isReading || !isPreviewOfChosenAgent">
                    <InstructionPreview :preview="preview" />
                </LoadingFade>
            </div>
        </template>
    </ReadingDialog>
</template>
