<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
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
    content?: DeletionData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const CANCEL = translate("core.frontend.deletion.delete_dialog.cancel");
</script>

<template>
    <OpenedDialog :title="content?.title" :close-label="CANCEL">
        <template v-if="content">
            <div class="flex flex-col gap-4 px-4 pt-3.5 pb-4" data-deletion>
                <p class="m-0 text-body text-text-3" v-text="content.line" />
                <template v-for="section in content.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact>
                        <ReaderLines :lines="section.lines" />
                    </TitledSection>
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="content">
                <PageActionButton :action="content.deleteAction" is-primary @click="emit('close')" />
            </template>
        </template>
    </OpenedDialog>
</template>
