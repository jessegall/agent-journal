<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import PanelTabs from "@components/tabs/PanelTabs.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { useRecordPageVisit } from "@shared/recordPageVisit";
import { translate } from "@shared/translate";
import type {
    ChatEditedFileData,
    ChatSubagentData,
    ChatTerminalLineData,
    SubagentActivityData,
    SubagentOverviewData,
    TalkMessageData,
} from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";
import { useOpenedMessage } from "../../composables/useOpenedMessage";
import { useTabScroll } from "../../composables/useTabScroll";
import ChatTerminal from "../display/ChatTerminal.vue";
import SubagentActivity from "../display/SubagentActivity.vue";
import SubagentFiles from "../display/SubagentFiles.vue";
import SubagentNow from "../display/SubagentNow.vue";
import SubagentOverview from "../display/SubagentOverview.vue";
import AgentTalk from "../talk/AgentTalk.vue";

/**
 * The subagent's header and tab links, which stand still, and beneath them the child page that is open or was asked for.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        subagent: ChatSubagentData;
        tabs: ChildScreenTabData[];
        activeTab: string;
        overview?: SubagentOverviewData;
        messages?: TalkMessageData[];
        activity?: SubagentActivityData[];
        files?: ChatEditedFileData[];
        commands?: ChatTerminalLineData[];
    }>(),
    {
        messages: () => [],
        activity: () => [],
        files: () => [],
        commands: () => [],
    },
);

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");

// ----------[ Composables ]----------

const { visit, tryAgain } = useRecordPageVisit();

// ----------[ Computed ]----------

const askedTab = computed(() => props.tabs.find(({ href }) => pathOf(href) === visit.value?.path));

const active = computed(() => askedTab.value?.key ?? props.activeTab);

const { openedId, litId } = useOpenedMessage(root, () =>
    active.value === "chat" ? props.messages.map(({ id }) => id) : [],
);

// ----------[ Lifecycle ]----------

useTabScroll(
    root,
    active,
    ["chat", "terminal"],
    () => (active.value === "chat" ? props.messages.at(-1)?.id : props.commands.at(-1)?.key),
    () => active.value === "chat" && openedId.value !== null,
);

// ----------[ Methods ]----------

function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}
</script>

<template>
    <RecordReader :reader="subagent.reader">
        <template #actions>
            <template v-if="subagent.stop"><PageActionButton :action="subagent.stop" data-subagent-stop /></template>
        </template>
        <template #main>
            <template v-if="subagent.now"><SubagentNow :now="subagent.now" /></template>
            <div
                ref="root"
                class="mt-3 flex min-w-0 flex-1 flex-col [--subagent-tabs-height:2.625rem] pointer-coarse:[--subagent-tabs-height:3.375rem]"
            >
                <PanelTabs
                    class="sticky top-0 z-4 h-(--subagent-tabs-height) flex-none border-b border-line bg-bg px-3 pointer-coarse:[&_[role=tab]]:h-10"
                    :tabs="tabs"
                    :open-key="active"
                    :label="subagent.name"
                />
                <PanelPage :is-loading="visit !== null" :has-failed="visit?.hasFailed" @try-again="tryAgain">
                    <SwitchCase :value="active">
                        <template #overview><SubagentOverview v-if="overview" :overview="overview" /></template>
                        <template #chat>
                            <template v-if="messages.length > 0">
                                <AgentTalk :messages="messages" :lit-id="litId" />
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.subagent_reader.no_messages')"
                                />
                            </template>
                        </template>
                        <template #activity>
                            <template v-if="activity.length > 0"><SubagentActivity :activity="activity" /></template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.subagent_reader.no_activity')"
                                />
                            </template>
                        </template>
                        <template #files>
                            <template v-if="files.length > 0">
                                <SubagentFiles
                                    class="[--file-edit-header-offset:var(--subagent-tabs-height)]"
                                    :files="files"
                                />
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.subagent_reader.no_files')"
                                />
                            </template>
                        </template>
                        <template #terminal>
                            <template v-if="commands.length > 0">
                                <div class="relative min-h-80 flex-1" data-subagent-terminal>
                                    <div class="absolute inset-0"><ChatTerminal :lines="commands" /></div>
                                </div>
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.subagent_reader.no_commands')"
                                />
                            </template>
                        </template>
                    </SwitchCase>
                </PanelPage>
            </div>
        </template>
    </RecordReader>
</template>
