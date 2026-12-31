<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import PanelTabs from "@components/tabs/PanelTabs.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { pathOf } from "@shared/pathOf";
import { useRecordPageVisit } from "@shared/recordPageVisit";
import { translate } from "@shared/translate";
import type {
    ChatEditedFileData,
    StartedAgentData,
    ChatTerminalLineData,
    StartedAgentNowData,
    StartedAgentActivityData,
    StartedAgentOverviewData,
    TalkMessageData,
} from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";
import { useOpenedMessage } from "@domain/chat/composables/useOpenedMessage";
import { useTabScroll } from "@domain/chat/composables/useTabScroll";
import { useTalkArrivals } from "@domain/chat/composables/useTalkArrivals";
import ChatTerminal from "@domain/chat/components/display/ChatTerminal.vue";
import StartedAgentActivity from "@domain/chat/components/display/StartedAgentActivity.vue";
import StartedAgentFiles from "@domain/chat/components/display/StartedAgentFiles.vue";
import StartedAgentNow from "@domain/chat/components/display/StartedAgentNow.vue";
import StartedAgentOverview from "@domain/chat/components/display/StartedAgentOverview.vue";
import AgentTalk from "@domain/chat/components/talk/AgentTalk.vue";

/**
 * The child's header and tab links, which stand still, and beneath them the child page that is open or was asked for.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        child: StartedAgentData;
        now?: StartedAgentNowData | null;
        tabs: ChildScreenTabData[];
        activeTab: string;
        overview?: StartedAgentOverviewData;
        messages?: TalkMessageData[];
        activity?: StartedAgentActivityData[];
        files?: ChatEditedFileData[];
        commands?: ChatTerminalLineData[];
    }>(),
    {
        now: null,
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
const talk = useTalkArrivals(
    () => props.child.key,
    () => props.messages,
);

// ----------[ Computed ]----------

const askedTab = computed(() => props.tabs.find(({ href }) => pathOf(href) === visit.value?.path));

const active = computed(() => askedTab.value?.key ?? props.activeTab);

const { openedId, litId } = useOpenedMessage(root, () =>
    active.value === "chat" ? talk.value.map(({ id }) => id) : [],
);

// ----------[ Lifecycle ]----------

useTabScroll(
    root,
    active,
    ["chat", "terminal"],
    () => (active.value === "chat" ? talk.value.at(-1)?.id : props.commands.at(-1)?.key),
    () => active.value === "chat" && openedId.value !== null,
);
</script>

<template>
    <RecordReader :reader="child.reader">
        <template #actions>
            <template v-if="child.stop"><PageActionButton :action="child.stop" data-started-agent-stop /></template>
        </template>
        <template #main>
            <template v-if="now"><StartedAgentNow :now="now" /></template>
            <div
                ref="root"
                class="mt-3 flex min-w-0 flex-1 flex-col [--started-agent-tabs-height:2.625rem] pointer-coarse:[--started-agent-tabs-height:3.375rem]"
            >
                <PanelTabs
                    class="sticky top-0 z-4 h-(--started-agent-tabs-height) flex-none border-b border-line bg-bg px-3 pointer-coarse:[&_[role=tab]]:h-10"
                    :tabs="tabs"
                    :open-key="active"
                    :label="child.name"
                />
                <PanelPage :is-loading="visit !== null" :has-failed="visit?.hasFailed" @try-again="tryAgain">
                    <SwitchCase :value="active">
                        <template #overview>
                            <template v-if="overview"><StartedAgentOverview :overview="overview" /></template>
                        </template>
                        <template #chat>
                            <template v-if="talk.length > 0">
                                <AgentTalk :messages="talk" :lit-id="litId" />
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.started_agent_reader.no_messages')"
                                />
                            </template>
                        </template>
                        <template #activity>
                            <template v-if="activity.length > 0">
                                <StartedAgentActivity :activity="activity" />
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.started_agent_reader.no_activity')"
                                />
                            </template>
                        </template>
                        <template #files>
                            <template v-if="files.length > 0">
                                <StartedAgentFiles
                                    class="[--file-edit-header-offset:var(--started-agent-tabs-height)]"
                                    :files="files"
                                />
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.started_agent_reader.no_files')"
                                />
                            </template>
                        </template>
                        <template #terminal>
                            <template v-if="commands.length > 0">
                                <div class="relative min-h-80 flex-1" data-started-agent-terminal>
                                    <div class="absolute inset-0"><ChatTerminal :lines="commands" /></div>
                                </div>
                            </template>
                            <template v-else>
                                <EmptyState
                                    density="panel"
                                    :title="translate('chat.frontend.reader.started_agent_reader.no_commands')"
                                />
                            </template>
                        </template>
                    </SwitchCase>
                </PanelPage>
            </div>
        </template>
    </RecordReader>
</template>
