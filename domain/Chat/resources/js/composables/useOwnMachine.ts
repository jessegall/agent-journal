import { computed, reactive, watch } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { translate } from "@shared/translate";
import type { ChatFolderData } from "@generated/types/chat";

const CHOICE_KEY = "new-chat-own-machine";

/** How a chat on your own machine runs: by itself, or in a terminal you open. */
export type OwnMachineMode = "headless" | "terminal";

/** What was chosen last: the machine, the project of the folder, how it runs and with which program. */
interface OwnMachineChoice {
    machine: string;
    project: string | null;
    path: string | null;
    mode: OwnMachineMode;
    program: string;
}

/**
 * The choice of a chat on your own machine, remembered in this browser: a folder that is gone, or on another machine,
 * is no longer chosen.
 */
export function useOwnMachine(folders: () => readonly ChatFolderData[], firstProgram: string) {
    const kept = readStoredJson("local", CHOICE_KEY, (decoded) => decoded as Partial<OwnMachineChoice> | null);
    const choice = reactive<OwnMachineChoice>({
        machine: kept?.machine ?? "",
        project: kept?.project ?? null,
        path: kept?.path ?? null,
        mode: kept?.mode ?? "headless",
        program: kept?.program ?? firstProgram,
    });

    const machines = computed(() => {
        const byKey = new Map(folders().map((folder) => [folder.machineKey, folder]));

        return [...byKey.values()].map((folder) => ({
            key: folder.machineKey,
            name: folder.machine ?? translate("chat.frontend.new_chat.terminal"),
            path:
                folders().find((one) => one.machineKey === folder.machineKey && one.project === choice.project)?.path ??
                null,
            isOnline: folders().some((one) => one.machineKey === folder.machineKey && one.isOnline),
        }));
    });

    const machine = computed(
        () =>
            machines.value.find((one) => one.key === choice.machine) ??
            machines.value.find((one) => one.isOnline) ??
            machines.value[0],
    );
    const folderList = computed(() => folders().filter((folder) => folder.machineKey === machine.value?.key));
    /** Only on the machine it was picked on: on another one the folder is asked for again. */
    const folder = computed(() =>
        choice.machine === machine.value?.key
            ? folderList.value.find((one) => one.project === choice.project && one.path === choice.path)
            : undefined,
    );

    function pick(picked: ChatFolderData): void {
        choice.machine = picked.machineKey;
        choice.project = picked.project;
        choice.path = picked.path;
    }

    watch(choice, (chosen) => keepStoredJson("local", CHOICE_KEY, chosen));

    return { choice, machines, machine, folderList, folder, pick };
}
