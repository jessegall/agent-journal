<script setup lang="ts">
import { computed, ref } from "vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { ProjectChoiceData } from "@generated/types/chat";
import type { TerminalProgramData } from "@generated/types/core";
import ProjectMenu from "../../../components/menu/ProjectMenu.vue";
import { useWaitingPage } from "../../../exports/useWaitingPage";
import NewChatLine from "./NewChatLine.vue";

/**
 * A new chat in your own terminal: a new project, with what links its folder, or one already on your machine, with
 * the program and the command that opens the chat in it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    projects: ProjectChoiceData[];
    terminals: readonly TerminalProgramData[];
    offersLink: boolean;
}>();

defineSlots<{
    link(props: { line: string }): unknown;
}>();

// ----------[ State ]----------

const program = ref(props.terminals[0]?.key ?? "");
const picked = ref(
    props.offersLink ? "" : (props.projects.find((candidate) => candidate.terminalCommand)?.option.value ?? ""),
);

// ----------[ Computed ]----------

const local = computed(() =>
    props.projects.filter((project) => project.terminalCommand).map((project) => ({ ...project, folders: [] })),
);
const project = computed(() => local.value.find((candidate) => candidate.option.value === picked.value));
const programs = computed(() => props.terminals.map((candidate) => ({ value: candidate.key, label: candidate.label })));

// ----------[ Lifecycle ]----------

useWaitingPage(() => (project.value ? { project: project.value.option.value, until: null } : null));

// ----------[ Methods ]----------

function markOf(key: string): TerminalProgramData["mark"] | null {
    return props.terminals.find((candidate) => candidate.key === key)?.mark ?? null;
}
</script>

<template>
    <div class="flex flex-col items-start gap-3" data-new-chat-terminal>
        <div class="flex flex-wrap items-center gap-3 px-1">
            <h2 class="text-field font-semibold text-text">{{ translate("chat.frontend.new_chat.terminal") }}</h2>
            <ProjectMenu
                :projects="local"
                :chosen="picked"
                folder=""
                :empty-label="translate('chat.frontend.new_chat.new_project')"
                @choose="picked = $event"
            />
            <template v-if="project">
                <SegmentedControl
                    v-model="program"
                    :label="translate('chat.frontend.new_chat.program')"
                    :items="programs"
                >
                    <template #icon="{ value }"><DriverIcon :mark="markOf(value)" :size="14" /></template>
                </SegmentedControl>
            </template>
        </div>
        <template v-if="project">
            <div class="self-stretch">
                <TerminalCommand :command="`${project.terminalCommand} ${program}`" />
            </div>
            <NewChatLine :text="translate('chat.frontend.new_chat.paste')" />
        </template>
        <template v-else>
            <div class="self-stretch">
                <slot name="link" :line="translate('chat.frontend.new_chat.in_folder')" />
            </div>
        </template>
    </div>
</template>
