<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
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

// ----------[ Lifecycle ]----------

onMounted(readReview);

// ----------[ Methods ]----------

function readReview(): void {
    router.reload({ only: ["review"], preserveErrors: true });
}
</script>

<template>
    <Dialog open size="lg" :title="TITLE" @close="emit('close')">
        <div class="space-y-3 px-5 py-4">
            <template v-if="review">
                <template v-if="review.agents.length">
                    <template v-for="agent in review.agents" :key="agent.actorId">
                        <AgentChanges :agent="agent" />
                    </template>
                </template>
                <template v-else>
                    <p class="text-small text-text-3">{{ review.upToDate }}</p>
                </template>
            </template>
            <template v-else>
                <LoadingText :text="READING" />
            </template>
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ CLOSE }}</GhostButton>
            <template v-if="review?.publish">
                <PageActionButton :action="review.publish" />
            </template>
        </template>
    </Dialog>
</template>
