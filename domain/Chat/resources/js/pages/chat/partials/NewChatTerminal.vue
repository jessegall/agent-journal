<script setup lang="ts">
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { NewChatTerminalData, ProjectChoiceData } from "@generated/types/chat";
import ProjectMenu from "../../../components/menu/ProjectMenu.vue";
import NewChatLine from "./NewChatLine.vue";

/**
 * A new chat in your own terminal: the project on your machine, the program, and the command that opens the chat.
 * Without a project on your machine it holds what links one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    projects: ProjectChoiceData[];
    terminals: readonly NewChatTerminalData[];
    chosen: string;
}>();

defineSlots<{
    link(props: { line: string }): unknown;
}>();

const emit = defineEmits<{
    choose: [project: string];
    adding: [];
    elsewhere: [];
}>();

// ----------[ State ]----------

const program = ref(props.terminals[0]?.key ?? "");
const linksFirst = ref(!props.projects.some((candidate) => candidate.terminalCommand));

// ----------[ Computed ]----------

const offered = computed(() =>
    props.projects
        .filter((project) => project.option.dialog || project.terminalCommand)
        .map((project) => ({ ...project, folders: [] })),
);
const runnable = computed(() => offered.value.filter((project) => project.terminalCommand));
const project = computed(
    () => runnable.value.find((candidate) => candidate.option.value === props.chosen) ?? runnable.value[0],
);
const programs = computed(() => props.terminals.map((candidate) => ({ value: candidate.key, label: candidate.label })));

// ----------[ Methods ]----------

function markOf(key: string): NewChatTerminalData["mark"] | null {
    return props.terminals.find((candidate) => candidate.key === key)?.mark ?? null;
}
</script>

<template>
    <div class="flex flex-col items-start gap-3" data-new-chat-terminal>
        <GhostButton size="small" data-where-elsewhere @click="emit('elsewhere')">
            <Icon name="back" :size="14" />
            {{ translate("chat.frontend.new_chat.elsewhere") }}
        </GhostButton>
        <div class="flex flex-wrap items-center gap-3 px-1">
            <h2 class="text-field font-semibold text-text">{{ translate("chat.frontend.new_chat.terminal") }}</h2>
            <template v-if="!linksFirst">
                <ProjectMenu
                    :projects="offered"
                    :chosen="project?.option.value ?? ''"
                    folder=""
                    @choose="emit('choose', $event)"
                    @adding="emit('adding')"
                />
                <SegmentedControl
                    v-model="program"
                    :label="translate('chat.frontend.new_chat.program')"
                    :items="programs"
                >
                    <template #icon="{ value }"><DriverIcon :mark="markOf(value)" :size="14" /></template>
                </SegmentedControl>
            </template>
        </div>
        <template v-if="linksFirst">
            <div class="self-stretch">
                <slot name="link" :line="translate('chat.frontend.new_chat.in_folder')" />
            </div>
        </template>
        <template v-else-if="project">
            <div class="self-stretch">
                <TerminalCommand :command="`${project.terminalCommand} ${program}`" />
            </div>
            <NewChatLine :text="translate('chat.frontend.new_chat.paste')" />
        </template>
    </div>
</template>
