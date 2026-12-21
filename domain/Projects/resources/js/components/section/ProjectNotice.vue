<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import IconBlock from "@components/display/IconBlock.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import type { StateTone } from "@generated/types/core";
import type { ProjectNoticeData } from "@generated/types/projects";

/**
 * What is wrong with a project or under way in it: red for a fault, amber for a warning, and a spinner for work that goes
 * on; the line to run and the actions stand under the words.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ProjectNoticeData;
}>();

const FRAMES: Partial<Record<StateTone, string>> = {
    danger: "border-danger-line bg-danger-soft",
    warn: "border-tone-warn/40 bg-bg-2",
};

const ICONS: Partial<Record<StateTone, string>> = {
    danger: "text-danger",
    warn: "text-tone-warn",
};
</script>

<template>
    <div
        class="rounded-card border px-4 py-3.5 text-body"
        :class="FRAMES[notice.tone] ?? 'border-border-2 bg-bg-2'"
        :role="notice.tone === 'danger' ? 'alert' : 'status'"
        data-project-notice
    >
        <IconBlock>
            <template #icon>
                <template v-if="notice.tone === 'busy'"><Spinner size="md" /></template>
                <template v-else>
                    <span :class="ICONS[notice.tone] ?? 'text-text-3'"><Icon name="help" :size="16" /></span>
                </template>
            </template>
            <p class="font-semibold wrap-anywhere text-text" v-text="notice.title" />
            <p class="wrap-anywhere text-pretty text-text-2" v-text="notice.text" />
            <template v-if="notice.command"><CopyableText class="mt-1" :text="notice.command" /></template>
            <template v-if="notice.actions.length > 0">
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <template v-for="action in notice.actions" :key="action.label">
                        <PageActionButton :action="action" size="touch" />
                    </template>
                </div>
            </template>
        </IconBlock>
    </div>
</template>
