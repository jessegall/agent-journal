<script setup lang="ts">
import { ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import AgentChanges from "@components/publishing/AgentChanges.vue";
import type { PublicationReviewData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * What each agent would get differently after publishing, file by file, with Publish to the agents; read when the dialog
 * opens. The lines of a file are read when it is opened.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: PublicationReviewData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("core.frontend.publishing.publication_review_dialog.title");
const CLOSE = translate("core.frontend.words.close");

// ----------[ State ]----------

const opened = ref<{ actorId: string; key: string } | null>(null);

// ----------[ Composables ]----------

const { reload } = useDialog();

// ----------[ Methods ]----------

function toggle(actorId: string, key: string): void {
    const isOpen = opened.value?.actorId === actorId && opened.value.key === key;

    opened.value = isOpen ? null : { actorId, key };

    if (!isOpen) reload({ only: ["openedFile"], data: { reviewedActorId: actorId, reviewedFile: key } });
}

function openedKeyOf(actorId: string): string | undefined {
    return opened.value?.actorId === actorId ? opened.value.key : undefined;
}
</script>

<template>
    <OpenedDialog :title="TITLE" :close-label="CLOSE" size="lg" body-height="tall">
        <template v-if="content">
            <div class="space-y-3 px-4 pt-3.5 pb-4">
                <template v-if="content.agents.length">
                    <template v-for="agent in content.agents" :key="agent.actorId">
                        <AgentChanges
                            :agent="agent"
                            :opened-key="openedKeyOf(agent.actorId)"
                            :opened-file="content.openedFile"
                            @toggle="(key) => toggle(agent.actorId, key)"
                        />
                    </template>
                </template>
                <template v-else>
                    <p class="text-small text-text-3">{{ content.upToDate }}</p>
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="content?.publish">
                <PageActionButton :action="content.publish" is-primary @click="emit('close')" />
            </template>
        </template>
    </OpenedDialog>
</template>
