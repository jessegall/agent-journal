<script setup lang="ts">
import { computed, ref } from "vue";
import LoadingFade from "@components/feedback/LoadingFade.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import Select from "@components/form/Select.vue";
import InstructionPreview from "@components/instructions/InstructionPreview.vue";
import type { InstructionPreviewData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * The preview of exactly what an agent reads, with a choice of the agent, read again when another agent is chosen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: InstructionPreviewData;
}>();

const TITLE = translate("core.frontend.instructions.instruction_preview_dialog.title");
const AGENT = translate("core.frontend.instructions.instruction_preview_dialog.agent");
const CLOSE = translate("core.frontend.instructions.instruction_preview_dialog.close");

// ----------[ State ]----------

const chosenAgentId = ref<string | null>(null);

// ----------[ Composables ]----------

const { reload } = useDialog();

// ----------[ Computed ]----------

const isPreviewOfChosenAgent = computed(
    () => chosenAgentId.value === null || props.content?.agentId === chosenAgentId.value,
);

// ----------[ Methods ]----------

function choose(agentId: string | null): void {
    if (!agentId) return;

    chosenAgentId.value = agentId;
    reload({ data: { agent: agentId } });
}
</script>

<template>
    <OpenedDialog :title="TITLE" :close-label="CLOSE" size="lg" body-height="tall">
        <template v-if="content" #default="{ isReading }">
            <div class="space-y-3 px-4 pt-3.5 pb-4">
                <template v-if="content.agents.length > 0">
                    <Select
                        :model-value="chosenAgentId ?? content.agentId"
                        :options="content.agents"
                        :placeholder="AGENT"
                        @update:model-value="choose"
                    />
                </template>
                <LoadingFade :loading="isReading || !isPreviewOfChosenAgent">
                    <InstructionPreview :preview="content" />
                </LoadingFade>
            </div>
        </template>
    </OpenedDialog>
</template>
