<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { DeletionData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * What would be lost with a record or its files, read when the dialog opens, and the Delete that agrees to lose exactly
 * that.
 */

// ----------[ Setup ]----------

defineProps<{
    recordId: string;
    deletion?: DeletionData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const READING = translate("core.frontend.deletion.delete_dialog.reading");
const CANCEL = translate("core.frontend.deletion.delete_dialog.cancel");
</script>

<template>
    <ReadingDialog
        :title="deletion?.title ?? READING"
        only="deletion"
        :values="{ record: recordId }"
        :waiting-text="READING"
        :close-label="CANCEL"
        @close="emit('close')"
    >
        <template v-if="deletion">
            <div class="space-y-4 py-4" data-deletion>
                <p class="px-6 text-body text-text-3" v-text="deletion.line" />
                <template v-for="section in deletion.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact is-inset>
                        <ReaderLines :lines="section.lines" is-inset />
                    </TitledSection>
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="deletion">
                <PageActionButton :action="deletion.deleteAction" is-primary @click="emit('close')" />
            </template>
        </template>
    </ReadingDialog>
</template>
