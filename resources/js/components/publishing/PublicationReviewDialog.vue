<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import AgentChanges from "@components/publishing/AgentChanges.vue";
import type { PublicationReviewData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * What each agent would get differently after publishing, file by file, with Publish to the agents; read when the dialog
 * opens.
 */

// ----------[ Setup ]----------

defineProps<{
    review?: PublicationReviewData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("core.frontend.publishing.publication_review_dialog.title");
const READING = translate("core.frontend.publishing.publication_review_dialog.reading");
const CLOSE = translate("core.frontend.publishing.publication_review_dialog.close");
</script>

<template>
    <ReadingDialog
        :title="TITLE"
        only="review"
        :waiting-text="READING"
        :close-label="CLOSE"
        size="lg"
        @close="emit('close')"
    >
        <template v-if="review">
            <div class="space-y-3 px-5 py-4">
                <template v-if="review.agents.length">
                    <template v-for="agent in review.agents" :key="agent.actorId">
                        <AgentChanges :agent="agent" />
                    </template>
                </template>
                <template v-else>
                    <p class="text-small text-text-3">{{ review.upToDate }}</p>
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="review?.publish">
                <PageActionButton :action="review.publish" is-primary @click="emit('close')" />
            </template>
        </template>
    </ReadingDialog>
</template>
