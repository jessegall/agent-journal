<script setup lang="ts">
import { computed, ref, watch } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import type { ChatFolderData, ProjectChoiceData } from "@generated/types/chat";
import type { TerminalProgramData } from "@generated/types/core";
import OwnMachineMenu from "../../../components/menu/OwnMachineMenu.vue";
import ProjectMenu from "../../../components/menu/ProjectMenu.vue";
import { useOwnMachine } from "../../../composables/useOwnMachine";
import { useWaitingPage } from "../../../exports/useWaitingPage";
import NewChatCommand from "./NewChatCommand.vue";
import NewChatFolderList from "./NewChatFolderList.vue";

/**
 * A new chat on your own machine: pick a folder your machines ran a chat in, then write the first message or run one
 * command in a terminal. Without a folder it shows what links one. The message box is the page's own: the model names
 * the folder it is written for, and what stands in its way.
 */

// ----------[ Types ]----------

export interface MachineWriting {
    folder: ChatFolderData;
    offline: { text: string; command: string } | null;
}

// ----------[ Setup ]----------

const props = defineProps<{
    folders: ChatFolderData[];
    terminals: readonly TerminalProgramData[];
    offersLink: boolean;
}>();

defineSlots<{
    link(props: { line: string }): unknown;
    browse?(): unknown;
}>();

const writing = defineModel<MachineWriting | null>("writing", { default: null });

// ----------[ State ]----------

const isLinking = ref(false);

// ----------[ Composables ]----------

const { choice, machines, machine, folderList, folder, pick } = useOwnMachine(
    () => props.folders,
    props.terminals[0]?.key ?? "",
);

// ----------[ Computed ]----------

const view = computed(() => {
    if (isLinking.value || props.folders.length === 0) return "link";

    return folder.value ? choice.mode : "folders";
});

const menuProjects = computed(() => folderList.value.map(projectOf));

const modes = computed(() => [
    { value: "headless" as const, label: translate("chat.frontend.new_chat.headless") },
    { value: "terminal" as const, label: translate("chat.frontend.new_chat.in_terminal") },
]);

const machineInSentence = computed(
    () => folder.value?.machine ?? translate("chat.frontend.new_chat.your_machine"),
);

const command = computed(() =>
    ["journal", choice.program, folder.value?.argument].filter((part) => part).join(" "),
);

const commandLine = computed(() =>
    translate(
        folder.value?.argument ? "chat.frontend.new_chat.run_anywhere" : "chat.frontend.new_chat.run_in_project",
        { machine: machineInSentence.value },
    ),
);

const offline = computed(() =>
    folder.value?.isOnline === false
        ? {
              text: translate("chat.frontend.new_chat.machine_offline", { machine: machineInSentence.value }),
              command: command.value,
          }
        : null,
);

const written = computed(() =>
    view.value === "headless" && folder.value ? { folder: folder.value, offline: offline.value } : null,
);

// ----------[ Watchers ]----------

watch(written, (now) => (writing.value = now), { immediate: true });

// ----------[ Lifecycle ]----------

useWaitingPage(() =>
    view.value === "terminal" && folder.value ? { project: folder.value.project, until: null } : null,
);

// ----------[ Methods ]----------

function chooseFolder(id: string): void {
    isLinking.value = id === "";

    const picked = folderList.value.find((one) => one.id === id);

    if (picked) pick(picked);
}

function chooseMachine(key: string): void {
    isLinking.value = false;
    choice.machine = key;
}

function projectOf(one: ChatFolderData): ProjectChoiceData {
    return {
        option: {
            value: one.id,
            label: one.name,
            parentValue: null,
            note: null,
            isUnavailable: false,
            icon: "folder",
            dialog: null,
            dangerSubmit: null,
        },
        startCommand: null,
        terminalCommand: null,
        folders: [],
        createHref: null,
        nameLimit: null,
        menu: null,
        retry: null,
    };
}
</script>

<template>
    <div class="flex flex-col items-start gap-3" data-new-chat-machine>
        <div class="flex min-h-7 flex-wrap items-center gap-1 self-stretch px-1 max-[760px]:px-0">
            <h2 class="mr-2 text-field font-semibold text-text max-[760px]:ml-1">
                {{ translate("chat.frontend.new_chat.terminal") }}
            </h2>
            <template v-if="machine">
                <OwnMachineMenu
                    :machines="machines"
                    :chosen="machine.key"
                    :can-connect="offersLink"
                    @choose="chooseMachine"
                    @connect="isLinking = true"
                />
            </template>
            <template v-if="folder && view !== 'link'">
                <ProjectMenu
                    :projects="menuProjects"
                    :chosen="folder.id"
                    folder=""
                    :empty-label="offersLink ? translate('chat.frontend.new_chat.new_project') : undefined"
                    @choose="chooseFolder"
                />
                <SegmentedControl
                    v-model="choice.mode"
                    class="ml-auto max-[760px]:w-full"
                    fills
                    :label="modes.map((mode) => mode.label).join(' · ')"
                    :items="modes"
                />
            </template>
        </div>
        <SwitchCase :value="view">
            <template #link>
                <EmptyState
                    v-if="folders.length === 0"
                    density="compact"
                    :title="translate('chat.frontend.new_chat.no_folders')"
                />
                <div v-if="offersLink" class="self-stretch">
                    <slot name="link" :line="translate('chat.frontend.new_chat.in_folder')" />
                </div>
            </template>
            <template #folders>
                <p class="px-1 text-small text-text-2">{{ translate("chat.frontend.new_chat.select_folder") }}</p>
                <NewChatFolderList :folders="folderList" @choose="pick" />
                <slot name="browse" />
            </template>
            <template #terminal>
                <NewChatCommand
                    v-model:program="choice.program"
                    class="self-stretch"
                    :terminals="terminals"
                    :command="command"
                    :line="commandLine"
                />
            </template>
        </SwitchCase>
    </div>
</template>
