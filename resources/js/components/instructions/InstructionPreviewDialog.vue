<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import Select from "@components/form/Select.vue";
import InstructionPreview from "@components/instructions/InstructionPreview.vue";
import type { InstructionPreviewData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { provideActionScope } from "@/composables/usePageActions";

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

const agentId = ref<string | null>(props.preview?.agentId ?? null);

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.preview?.forms ?? [] });
onMounted(() => readPreview(null));

// ----------[ Methods ]----------

function readPreview(chosen: string | null): void {
    const data = chosen === null ? {} : { agent: chosen };

    router.reload({
        only: ["preview"],
        data,
        preserveErrors: true,
        onSuccess: () => (agentId.value = props.preview?.agentId ?? null),
    });
}
</script>

<template>
    <Dialog open size="lg" :title="TITLE" @close="emit('close')">
        <div class="space-y-3 px-5 py-4">
            <template v-if="preview">
                <template v-if="preview.agents.length > 0">
                    <Select
                        v-model="agentId"
                        :options="preview.agents"
                        :placeholder="AGENT"
                        @update:model-value="readPreview"
                    />
                </template>
                <InstructionPreview :preview="preview" />
            </template>
            <template v-else>
                <LoadingText :text="READING" />
            </template>
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ CLOSE }}</GhostButton>
        </template>
    </Dialog>
</template>
