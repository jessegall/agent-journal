<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import Tab from "@components/tabs/Tab.vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import type { ChatSubagentData, ChatTerminalLineData } from "@generated/types/chat";
import { useSubagentTab, type SubagentTab } from "../../composables/useSubagentTab";
import { useTabScroll } from "../../composables/useTabScroll";
import SubagentActivity from "../display/SubagentActivity.vue";
import SubagentFiles from "../display/SubagentFiles.vue";
import SubagentNow from "../display/SubagentNow.vue";
import SubagentOverview from "../display/SubagentOverview.vue";
import SubagentTalk from "../display/SubagentTalk.vue";
import ChatTerminal from "../display/ChatTerminal.vue";

/**
 * A subagent of a chat as it works: what it does now, and under tabs that stay in sight its tasks with its log, what it
 * and its agent wrote, what it did, the files it changed and the commands it ran.
 */

// ----------[ Types ]----------

type SubagentText = SubagentTab | "no_messages" | "no_activity" | "no_files" | "no_commands";

// ----------[ Setup ]----------

const props = defineProps<{
    subagent: ChatSubagentData;
}>();

const text = (key: SubagentText) => translate(`chat.frontend.reader.subagent_reader.${key}`);

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");

// ----------[ Composables ]----------

const active = useSubagentTab(() => props.subagent);

useTabScroll(root, active, "terminal", () => props.subagent.activity);

// ----------[ Computed ]----------

const commands = computed(() =>
    props.subagent.activity
        .map((line) => line.command)
        .filter((command): command is ChatTerminalLineData => command !== null)
        .reverse(),
);

const tabs = computed(() => [
    { key: "overview", label: text("overview"), count: 0 },
    { key: "chat", label: text("chat"), count: props.subagent.messages.length },
    { key: "activity", label: text("activity"), count: 0 },
    { key: "files", label: text("files"), count: props.subagent.files.length },
    { key: "terminal", label: text("terminal"), count: 0 },
]);
</script>

<template>
    <RecordReader :reader="subagent.reader">
        <template #actions>
            <template v-if="subagent.stop"><PageActionButton :action="subagent.stop" data-subagent-stop /></template>
        </template>
        <template #main>
            <template v-if="subagent.now"><SubagentNow :now="subagent.now" /></template>
            <div ref="root" class="mt-3 flex flex-1 flex-col">
                <Tabs v-model="active" variant="bare" :label="subagent.name" class="subagent-tabs flex-1 flex-col">
                    <template #tabs>
                        <template v-for="tab in tabs" :key="tab.key">
                            <Tab pill bare :value="tab.key" :label="tab.label" :count="tab.count || null" />
                        </template>
                    </template>
                    <template #panels>
                        <TabPanel value="overview"><SubagentOverview :subagent="subagent" /></TabPanel>
                        <TabPanel value="chat">
                            <template v-if="subagent.messages.length > 0">
                                <SubagentTalk :messages="subagent.messages" />
                            </template>
                            <template v-else><EmptyState density="panel" :title="text('no_messages')" /></template>
                        </TabPanel>
                        <TabPanel value="activity">
                            <template v-if="subagent.activity.length > 0">
                                <SubagentActivity :activity="subagent.activity" />
                            </template>
                            <template v-else><EmptyState density="panel" :title="text('no_activity')" /></template>
                        </TabPanel>
                        <TabPanel value="files">
                            <template v-if="subagent.files.length > 0">
                                <SubagentFiles :files="subagent.files" />
                            </template>
                            <template v-else><EmptyState density="panel" :title="text('no_files')" /></template>
                        </TabPanel>
                        <TabPanel value="terminal" class="flex flex-1 flex-col">
                            <template v-if="commands.length > 0">
                                <div class="relative min-h-80 flex-1" data-subagent-terminal>
                                    <div class="absolute inset-0"><ChatTerminal :lines="commands" /></div>
                                </div>
                            </template>
                            <template v-else><EmptyState density="panel" :title="text('no_commands')" /></template>
                        </TabPanel>
                    </template>
                </Tabs>
            </div>
        </template>
    </RecordReader>
</template>

<style>
.subagent-tabs > [role="tablist"] {
    position: sticky;
    top: 0;
    z-index: 4;
    flex: none;
    gap: 2px;
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    padding: 6px 14px;
}

@media (pointer: coarse) {
    .subagent-tabs > [role="tablist"] {
        padding: 4px 8px;
    }

    .subagent-tabs > [role="tablist"] :is(.group\/tab, [role="tab"]) {
        height: 40px;
    }
}
</style>
