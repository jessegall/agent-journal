<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import FoldedText from "@components/text/FoldedText.vue";
import SubagentActivity from "../display/SubagentActivity.vue";
import SubagentFiles from "../display/SubagentFiles.vue";
import type { ChatLayoutData, ChatSubagentData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * A subagent of a chat as it works: what it does now or how it ended, the task it was given, the files it changed and
 * every tool it used, the newest first, with the way to its own page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    subagent: ChatSubagentData;
    labels: Pick<ChatLayoutData, "inputLabel" | "outputLabel" | "noOutputText">;
}>();

// ----------[ Computed ]----------

const followsSection = computed(() => Boolean(props.subagent.reader.bodyHtml || props.subagent.reader.leadingSection));
</script>

<template>
    <RecordReader :reader="subagent.reader">
        <template #actions>
            <SecondaryButton size="small" :href="subagent.agentHref" data-open-agent>
                {{ translate("chat.frontend.reader.subagent_reader.open_agent") }}
            </SecondaryButton>
        </template>
        <template #main>
            <div class="flex flex-col gap-6.5 pb-7" :class="{ 'pt-5': !followsSection }">
                <template v-if="subagent.work">
                    <TitledSection
                        :title="translate('chat.frontend.reader.subagent_reader.task')"
                        :level="3"
                        compact
                        is-inset
                    >
                        <FoldedText class="px-6" :text="subagent.work" />
                    </TitledSection>
                </template>
                <SubagentFiles :files="subagent.files" />
                <SubagentActivity :activity="subagent.activity" :labels="labels" />
            </div>
        </template>
    </RecordReader>
</template>
