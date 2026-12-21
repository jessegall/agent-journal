<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import type { ProjectNoticeData } from "@generated/types/projects";

/**
 * What is wrong with a project or under way in it: red for a fault, amber for a warning, and a spinner for work that goes
 * on; the line to run and the actions stand under the words.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ProjectNoticeData;
}>();
</script>

<template>
    <NoticePanel :tone="notice.tone" :title="notice.title" :text="notice.text" data-project-notice>
        <template #body>
            <template v-if="notice.command"><CopyableText class="mt-1" :text="notice.command" /></template>
            <template v-if="notice.actions.length > 0">
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <template v-for="action in notice.actions" :key="action.label">
                        <PageActionButton :action="action" size="touch" />
                    </template>
                </div>
            </template>
        </template>
    </NoticePanel>
</template>
